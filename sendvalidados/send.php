<?php

sleep(1);

/////////////////////////////// function

function sendqr($evento,$qr,$key) {

    $url = "https://efolia.net.br/admin/produtor/json/facial/f_sendbip.php?ev=".$evento."&qr=".$qr."&key=".$key."";
    echo "aqui $url <p>";

    $curl = curl_init();

    curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'GET',
    ));

    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

    curl_close($curl);

    if ($httpCode != 200) {
    return "notok";
    } else {
    return $response;
    }

}

///////////////////////////////////

$tstamp_ini = time();

//$path_base = $_SERVER['DOCUMENT_ROOT'];
$path_base = 'c:/xampp/htdocs/';

// conecta ao bando de dados
include($path_base.'/ap_controleacesso/bd.php');

// pega tarefas b
$sql_le = " SELECT id, evento, evsis, card_num, card_name, tstamp_entrou FROM `ac_validados` WHERE `status` = 1 AND `tem_cardnum` = 1 AND `sinc` = 0 group by card_num ORDER BY `ac_validados`.`tstamp_entrou` DESC limit 0,10; ";
$exe_le = mysqli_query($con_ac, $sql_le);
$tot_le = mysqli_num_rows($exe_le);

if ($tot_le == 0) {
echo "Nenhuma validacao encontrada.";
exit;
}

$le = 0;
// lista todos as tarefas do servidor
while ($data_le=mysqli_fetch_array($exe_le)) {
$le++;

// dados da tarefa
$id = $data_le['id'];
$evsis = $data_le['evsis'];
$evento = $data_le['evento'];
$qr = $data_le['card_num'];
$fac_name = $data_le['card_name'];
$tstamp_entrou = $data_le['tstamp_entrou'];
$data_entrou = date('Y-m-d', $tstamp_entrou);
$hora_entrou = date('H:i:s', $tstamp_entrou);
$sendqr = "".$qr."_".$data_entrou."_".$hora_entrou."";
$key = "10101993";

echo "$id $evento $evsis qr $qr fac $fac_name t $tstamp_entrou - $data_entrou - $hora_entrou<br>";

$retorno = sendqr($evsis,$sendqr,$key);
$dados = json_decode($retorno, true);
$status = $dados["status"];
echo "status: $status<br>";

if ($status == "ok") {
$up_sql = " UPDATE `ac_validados` SET `sinc` = '1' WHERE `evsis` = '".$evsis."' AND `card_num` = '".$qr."' ";
mysqli_query($con_ac, $up_sql);
}

} // fim do while

$tstamp_fim = time();
$tstamp_dif = $tstamp_fim-$tstamp_ini;

echo "<p>";
echo "T Ini $tstamp_ini <br>";
echo "T Fim $tstamp_fim <br>";
echo "T DIF $tstamp_dif segundos <br>";


?>
