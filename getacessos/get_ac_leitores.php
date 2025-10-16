<?php

sleep(1);

//$path_base = $_SERVER['DOCUMENT_ROOT'];
$path_base = 'c:/xampp/htdocs/';

// conecta ao bando de dados
include($path_base.'/ap_controleacesso/bd.php');

// functions intelbras
include($path_base.'/ap_controleacesso/ibras_functions.php');

$today_data = date("Y-m-d");
$today_hora = date("H:i:s");

$le_us = "admin";
$le_pw = "10101993@1993";

// verifica se tem evento ativo
$sql_ev = " SELECT id, idsis, data_ini FROM `ac_evento` WHERE `ativo` = 'sim' order by id DESC limit 0,1 ";
$exe_ev = mysqli_query($con_ac, $sql_ev) or die("Erro no banco de dados!");
$tot_ev = mysqli_num_rows($exe_ev);
$data_ev = mysqli_fetch_array($exe_ev);

if ($tot_ev == 0) {
echo "Nenhum Evento Ativo no Momento";
exit;
}

$ev_id = $data_ev['id'];
$ev_idsis = $data_ev['idsis'];
$ev_dataini = $data_ev['data_ini'];
$ev_dataini_ar = explode("-", $ev_dataini);
$ev_dataini_ano = $ev_dataini_ar[0];
$ev_dataini_mes = $ev_dataini_ar[1];
$ev_dataini_dia = $ev_dataini_ar[2];

$ev_dataini_tstamp  = mktime(0, 0, 1, $ev_dataini_mes, $ev_dataini_dia, $ev_dataini_ano);
// gmt -3 horas
$ev_dataini_tstamp_gmt  = $ev_dataini_tstamp-10800;

//echo $ev_dataini_tstamp_gmt;
//echo "<p>";

// pega leitores deste evento
$sql_le = " SELECT id, ip, tstamp_uacesso, exec_uacesso, portaria  FROM `ac_leitores` WHERE `evento` = '".$ev_id."' AND `ativo` = 'sim' ORDER BY `ac_leitores`.`exec_uacesso` ASC LIMIT 0,1 ";
$exe_le = mysqli_query($con_ac, $sql_le);
$tot_le = mysqli_num_rows($exe_le);

if ($tot_le == 0) {
echo "Nenhum Leitor Ativo para este Evento.";
exit;
}

$le = 0;
// lista todos os leitores deste evento
while ($data_le=mysqli_fetch_array($exe_le)) {
$le++;

// dados do leitor
$id_leitor = $data_le['id'];
$ip_leitor = $data_le['ip'];
$exec_uacesso = $data_le['exec_uacesso'];
$tstamp_uacesso = $data_le['tstamp_uacesso'];
$portaria = $data_le['portaria'];

mysqli_query($con_ac, " UPDATE `ac_leitores` SET `exec_uacesso` = `exec_uacesso`+1 WHERE `ac_leitores`.`id` = '".$id_leitor."' ");


if ( $tstamp_uacesso == 0 ) { $tstamp_uacesso = $ev_dataini_tstamp_gmt; }

$retorno = ibras_getac($ip_leitor, $le_us, $le_pw, $tstamp_uacesso);

if ( $retorno == false ) {
echo "sem retorno";
exit;
}

// Divide o texto em linhas
$linhas = explode("\n", $retorno);

// Array para armazenar os resultados
$resultado = array();
$found = 0;

$indice = -1;

foreach ($linhas as $linha) {

// Verifica se a linha contém 'found='
    if (strpos($linha, 'found=') !== false) {
        list($chave, $valor) = explode('=', $linha, 2);
        $found = trim($valor);
    } else {

    // Usando expressões regulares para extrair informações
    preg_match('/^records\[(\d+)\]\.([a-zA-Z0-9_]+)=(.*)$/', $linha, $matches);

    if ($matches) {
        $indice = $matches[1];
        $chave_interna = $matches[2];
        $valor = trim($matches[3]);

        // Se o índice ainda não existe, crie um array associativo vazio para ele
        if (!isset($resultado[$indice])) {
            $resultado[$indice] = [];
        }

        // Adicione a chave interna e o valor ao array associativo
        $resultado[$indice][$chave_interna] = $valor;
    } elseif ($indice >= 0) {
    // Se a linha não corresponder ao padrão, use o formato chave=valor
    $parts = explode('=', $linha, 2);
    $chave = isset($parts[0]) ? $parts[0] : null;
    $valor = isset($parts[1]) ? $parts[1] : null;

    if ($chave !== null) {
        $resultado[$indice][$chave] = $valor;
    }

    }

    }

} // fim do foreach

} // fim do while de leitores

// Saída do array
//print_r($resultado);

echo "found $found";

if ($found >= 1) {

foreach ($resultado as $key_a => $value_a) {

$ac_tipo = $value_a["Type"];
$ac_status = $value_a["Status"];
$ac_ercode = $value_a["ErrorCode"];
$ac_snap = $value_a["URL"];
$ac_tstamp = $value_a["CreateTime"];
$ac_uid = $value_a["UserID"];
$ac_unome = $value_a["CardName"];
$ac_ucard = $value_a["CardNo"];
$ac_rec = $value_a["RecNo"];

$temcardnum = 0;
if ($ac_ucard != "") {
$temcardnum = 1;
}

$ac_tstamp_up = $ac_tstamp+1;

// cadastra acesso
$sql_acin = " INSERT INTO `ac_validados` (`id`, `recnum`, `arkey`, `evento`, `evsis`, `leitor`, `portaria`, `tstamp_entrou`, `status`, `er_code`, `uid`, `tem_cardnum`, `card_num`, `card_name`, `url`, `sinc`) VALUES (NULL, '$ac_rec', '$key_a', '$ev_id', '$ev_idsis', '$id_leitor', '$portaria', '$ac_tstamp', '$ac_status', '$ac_ercode', '$ac_uid', '$temcardnum', '$ac_ucard', '$ac_unome', '$ac_snap', '0') ";
mysqli_query($con_ac, $sql_acin);

// update ultimo tstamp
mysqli_query($con_ac, " UPDATE `ac_leitores` SET `tstamp_uacesso` = '".$ac_tstamp_up."' WHERE `ac_leitores`.`id` = '".$id_leitor."' ");


} // fim do foreach

} // fim do found


?>
