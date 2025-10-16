<?php
$path_base = $_SERVER['DOCUMENT_ROOT'];
include($path_base . '/ap_controleacesso/bd.php'); // $con_ac

header('Content-Type: text/plain; charset=UTF-8');

// helpers
function norm_dev($s){
    $s = strtolower(trim((string)$s));
    if ($s === '' || $s === 'notfound' || $s === '0' || $s === 'n/a' || $s === 'na' || $s === 'none') return null;
    return $s;
}
function esc($c, $s){ return mysqli_real_escape_string($c, (string)$s); }

// datas locais (para payload)
$hoje  = date('Y-m-d');
$agora = date('H:i:s');

// 0) evento ativo
$sql_ev = "SELECT * FROM `ac_evento` WHERE `ativo`='sim' ORDER BY id DESC LIMIT 1";
$exe_ev = mysqli_query($con_ac, $sql_ev);
if (!$exe_ev) { echo "erro_bd"; exit; }

if (mysqli_num_rows($exe_ev) == 0) {
    echo "erro_sem_evento_ativo";
    exit;
}
$ev = mysqli_fetch_assoc($exe_ev);
$id_evento_local = (int)$ev['id'];
$id_evento_sis   = (int)$ev['idsis'];
if ($id_evento_sis <= 0) { echo "erro_evento_invalido"; exit; }

// 1) valida: todos os leitores precisam ter device_1 e device_2 válidos
$sql_chk = "
  SELECT 1 FROM ac_leitores
  WHERE
    ( NULLIF(TRIM(device_1),'') IS NULL
      OR LOWER(TRIM(device_1)) IN ('notfound','n/a','na','none','0')
    )
    OR
    ( NULLIF(TRIM(device_2),'') IS NULL
      OR LOWER(TRIM(device_2)) IN ('notfound','n/a','na','none','0')
    )
  LIMIT 1
";
$chk = mysqli_query($con_ac, $sql_chk);
if (!$chk) { echo "erro_bd"; exit; }
if (mysqli_num_rows($chk) > 0) { echo "erro_devices"; exit; }

// 2) monta payload e envia leitores ao servidor remoto (obrigatório)
$rows = [];
$q = "SELECT id, ip, device_1, device_2 FROM ac_leitores WHERE ativo='sim'";
$r = mysqli_query($con_ac, $q);
if (!$r) { echo "erro_bd"; exit; }

while ($o = mysqli_fetch_assoc($r)) {
    $d1 = norm_dev($o['device_1']);
    $d2 = norm_dev($o['device_2']);
    foreach ([$d1, $d2] as $dev) {
        if (!$dev) continue;
        $rows[] = [
            'leitor_id' => (int)$o['id'],
            'deviceid'  => $dev,
            'iplocal'   => $o['ip'],
            'idevento'  => $id_evento_sis, // <<< usa o id do servidor
            'data'      => $hoje,
            'hora'      => $agora,
        ];
    }
}
$payload = ['leitores' => $rows];

$remoteUrl   = 'https://semax.eurekha.com.br/byface/recv_leitores.php';
$bearerToken = 'AP360_10101993'; // mesmo token

$ch = curl_init($remoteUrl);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $bearerToken
    ],
    CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT        => 15,
]);
$resp_envio = curl_exec($ch);
$err_envio  = curl_error($ch);
$code_envio = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
curl_close($ch);

// valida retorno do servidor
$ok_envio = false;
if (!$err_envio && $code_envio >= 200 && $code_envio < 300) {
    $js_env = json_decode($resp_envio, true);
    if (is_array($js_env) && !empty($js_env['ok'])) { $ok_envio = true; }
}
if (!$ok_envio) { echo "erro_envio"; exit; }

// 3) baixa portarias do servidor
$url = "https://semax.eurekha.com.br/byface/f_portarias.php?ev=" . $id_evento_sis;
$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_ENCODING => '',
    CURLOPT_MAXREDIRS => 10,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
    CURLOPT_CUSTOMREQUEST => 'GET',
]);
$response = curl_exec($curl);
$err_ev   = curl_error($curl);
$code_ev  = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
curl_close($curl);

if ($err_ev || $code_ev < 200 || $code_ev >= 300) {
    echo "erro_portaria_remota";
    exit;
}

$dados = json_decode($response, true);
if (!is_array($dados)) {
    echo "erro_json_portaria";
    exit;
}

// 4) aplica localmente
mysqli_query($con_ac, "DELETE FROM ac_portarias WHERE `evento` = " . (int)$id_evento_local);

foreach ($dados as $value) {
    $p_id   = (int)$value['id'];
    $p_nome = esc($con_ac, $value['name'] ?? '');
    $p_evext= (int)$value['evento'];
    $p_array= esc($con_ac, $value['marray'] ?? '');
    $p_data = esc($con_ac, $value['valdata'] ?? '');
    $p_hora = esc($con_ac, $value['valhora'] ?? '');
    $p_time = esc($con_ac, $value['tserver'] ?? '');

    $sql_portas = "
      INSERT INTO `ac_portarias`
        (`id`, `evento`, `evext`, `nome`, `arlotes`, `valto_data`, `valto_hora`, `atualizacao`)
      VALUES
        ($p_id, ".(int)$id_evento_local.", $p_evext, '$p_nome', '$p_array', '$p_data', '$p_hora', '$p_time')
      ON DUPLICATE KEY UPDATE
        `evento` = VALUES(`evento`),
        `evext`  = VALUES(`evext`),
        `nome`   = VALUES(`nome`),
        `arlotes`= VALUES(`arlotes`),
        `valto_data`=VALUES(`valto_data`),
        `valto_hora`=VALUES(`valto_hora`),
        `atualizacao`=VALUES(`atualizacao`)
    ";
    mysqli_query($con_ac, $sql_portas);

    // tarefas por lote
    $arlotes = array_filter(array_map('trim', explode(',', $value['marray'] ?? '')));
    foreach ($arlotes as $valuel) {
        $valuel_int = (int)$valuel;
        if ($valuel_int <= 0) continue;
        $sql_tl = "
          INSERT IGNORE INTO `ac_tarefas_l` (`idlote`, `portaria`, `evento`, `evext`)
          VALUES ($valuel_int, $p_id, ".(int)$id_evento_local.", $p_evext)
        ";
        mysqli_query($con_ac, $sql_tl);
    }
}

echo "Portaria executada com sucesso";
