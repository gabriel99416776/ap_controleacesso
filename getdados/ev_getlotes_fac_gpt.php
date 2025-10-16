<?php

$tstamp_ini = microtime(true);

usleep(100000);

$path_base = 'c:/xampp/htdocs/';

// conecta ao bando de dados
include($path_base . '/ap_controleacesso/bd.php');

$today_data = date("Y-m-d");
$today_hora = date("H:i:s");
$tstamp_local = time();

$limit = 20;

// Definir tempo máximo total de execução (ex: 50s)
$stop_time = time() + 50;

// função para limpar acentos
function limpa_nome($string)
{
    $string = mb_convert_encoding($string, 'UTF-8', 'UTF-8, ISO-8859-1, ASCII');
    $string = @iconv('UTF-8', 'ASCII//TRANSLIT', $string);
    if ($string === false) {
        $string = '';
    }
    $string = preg_replace('/[^A-Za-z0-9 ]/', '', $string);
    $string = preg_replace('/\s+/', ' ', $string);
    return trim($string);
}

// === PEGA LOTE === (com evento + evext no mesmo select!)

$sql_tl = "
    SELECT idlote, evento, evext, MIN(att_local_fac) AS att_local_fac
    FROM ac_tarefas_l
    WHERE evento IN (SELECT id FROM ac_evento WHERE ativo = 'sim')
    GROUP BY idlote
    ORDER BY att_local_fac ASC
    LIMIT 1
";

$exe_tl = mysqli_query($con_ac, $sql_tl) or die("Erro no banco de dados!");
$tot_tl = mysqli_num_rows($exe_tl);

if ($tot_tl == 0) {
    echo "Nenhum Lote de Evento Ativo\n";
    exit;
}

$data_tl = mysqli_fetch_array($exe_tl);
$lt_idlote = $data_tl['idlote'];
$lt_evento = $data_tl['evento'];
$lt_eventoext = $data_tl['evext'];

// === PEGA PORTARIAS DESTE LOTE ===

$sql_portarias = "
    SELECT DISTINCT portaria
    FROM ac_tarefas_l
    WHERE idlote = $lt_idlote
";

$exe_portarias = mysqli_query($con_ac, $sql_portarias) or die("Erro no banco de dados!");

$ar_portarias = [];
while ($data_port = mysqli_fetch_array($exe_portarias)) {
    $ar_portarias[] = $data_port['portaria'];
}

echo "PROCESSANDO LOTE $lt_idlote | EVENTO $lt_evento | PORTARIAS: " . implode(",", $ar_portarias) . "\n";

// === FAZ GET DO LOTE ===

$url = "https://semax.eurekha.com.br/byface/f_inglotes_facn.php?ev=$lt_eventoext&lote=$lt_idlote&u_tstamp=0&f_limit=$limit&validos=sim";

$curl = curl_init();

curl_setopt_array($curl, array(
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_ENCODING => '',
    CURLOPT_MAXREDIRS => 10,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
    CURLOPT_CUSTOMREQUEST => 'GET',
));

$response = curl_exec($curl);
$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

curl_close($curl);

if ($httpCode != 200) {
    echo "Erro de servidor $httpCode\n";
    exit;
}

$dados = json_decode($response, true);

if ($dados === null) {
    echo "Erro ao decodificar o JSON.\n";
    echo $response . "\n\n";
    exit;
}

$qtd_itens = $dados['qtd_res'];

if (intval($qtd_itens) == 0) {
    echo "LOTE $lt_idlote | ITENS $qtd_itens | Nenhum item encontrado\n";

    // marca timestamp como atualizado
    $tstamp_local = time();
    $sql_uptl = "UPDATE ac_tarefas_l SET att_local_fac = '$tstamp_local' WHERE idlote = $lt_idlote";
    mysqli_query($con_ac, $sql_uptl);
    exit;
}

$uitem_tstamp = $dados['utstamp_server'];

// === PROCESSA USUÁRIOS ===

foreach ($dados['tkts'] as $value) {

    if (time() > $stop_time) {
        echo "Tempo limite atingido, encerrando.\n";
        exit;
    }

    $u_seq = $value['seq'];
    $u_nome_raw = $value['nome'] ?? '';
    $u_nome = limpa_nome($u_nome_raw);

    $u_qrcode = $value['qrcode'] ?? '';
    $u_setor = $value['setor'] ?? '';
    $u_basefoto = $value['basefoto'] ?? '';
    $u_tipo = ($value['tipo'] == "facial") ? "foto" : ($value['tipo'] ?? '');
    $u_tstamp = $value['tstamp'] ?? time();

    // INSERT ac_users
    $sql_inuser = "
INSERT INTO ac_users 
(`id_server`, `evento`, `evext`, `idlote`, `setor`, `portaria`, `ref_ext`, `status`, `nome`, `qrcode`, `nfc`, `foto64`, `tipo`, `entrou`, `uacesso`, `uatt_user`, `uatt_ing`) 
VALUES 
(NULL, '$lt_evento', '$lt_eventoext', '$lt_idlote', '$u_setor', '', '$u_seq', '0', '$u_nome', '$u_qrcode', '', '$u_basefoto', '$u_tipo', 'nao', '0', '$u_tstamp', '$u_tstamp') 
ON DUPLICATE KEY UPDATE 
evento = '$lt_evento',
evext = '$lt_eventoext',
idlote = '$lt_idlote',
setor = '$u_setor',
status = '0',
nome = '$u_nome',
qrcode = '$u_qrcode',
foto64 = '$u_basefoto',
tipo = '$u_tipo',
entrou = 'nao',
uatt_user = '$u_tstamp',
uatt_ing = '$u_tstamp'
";

    if (!mysqli_query($con_ac, $sql_inuser)) {
        echo "Erro INSERT ac_users: " . mysqli_error($con_ac) . "\n";
        continue;
    }

    // pega ID do user
    $id_user = mysqli_insert_id($con_ac);
    if ($id_user == 0) {
        // já existia
        $sql_get_id = "SELECT id_server FROM ac_users WHERE ref_ext = '$u_seq' AND evento = '$lt_evento' LIMIT 1";
        $res_id = mysqli_query($con_ac, $sql_get_id);
        $row_id = mysqli_fetch_array($res_id);
        $id_user = $row_id['id_server'] ?? 0;
    }

    // === INSERE AC_USER_SYNC PARA CADA PORTARIA ===
    foreach ($ar_portarias as $portaria) {

        $sql_sync_insert = "
INSERT IGNORE INTO ac_user_sync (id_user, id_leitor)
SELECT '$id_user', id
FROM ac_leitores
WHERE portaria = '$portaria' AND ativo = 'sim'
";

        if (!mysqli_query($con_ac, $sql_sync_insert)) {
            echo "Erro INSERT ac_user_sync: " . mysqli_error($con_ac) . "\n";
        } else {
            echo "SYNC → id_user $id_user → PORTARIA $portaria\n";
        }
    } // fim foreach portaria
} // fim foreach usuário

// === Atualiza timestamp do lote ===

$tstamp_local = time();
$sql_uptl = "UPDATE ac_tarefas_l SET att_server_fac = '$uitem_tstamp', att_local_fac = '$tstamp_local' WHERE idlote = $lt_idlote";
mysqli_query($con_ac, $sql_uptl);

$tstamp_fim = microtime(true);
$tstamp_dif = $tstamp_fim - $tstamp_ini;

$t_dif_seg = floor($tstamp_dif);
$t_dif_ms = round(($tstamp_dif - $t_dif_seg) * 1000);

echo "### LOTE $lt_idlote | ITENS $qtd_itens | FIM. $t_dif_seg s ( $t_dif_ms ms )\n";
