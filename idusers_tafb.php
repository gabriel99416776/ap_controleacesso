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

// dados do leitor
$le_ip = "192.168.1.102";
$le_us = "admin";
$le_pw = "82558237@Sws";
$tstamp_ini = time();

//$deleta_users = ibras_dellusers($le_ip,$le_us,$le_pw);
//exit;

// pega tarefas b
$sql_le = " SELECT `ac_tarefas_b`.`id`, `ac_leitores`.`ip`, `ac_tarefas_b`.`leitor`, `ac_tarefas_b`.`portaria`, `ac_tarefas_b`.`linha_inicial`, `ac_tarefas_b`.`limit_inicial`, `ac_tarefas_b`.`limit_itens`, `ac_tarefas_b`.`u_exec` FROM `ac_tarefas_b` INNER JOIN `ac_leitores` ON `ac_tarefas_b`.`leitor` = `ac_leitores`.`id`  WHERE `ac_tarefas_b`.`qids` = '' ORDER BY `ac_tarefas_b`.`id` ASC limit 0,1000; ";
$exe_le = mysqli_query($con_ac, $sql_le);
$tot_le = mysqli_num_rows($exe_le);

if ($tot_le == 0) {
echo "Nenhuma Tarefa Encontrada.";
exit;
}

$le = 0;
// lista todos as tarefas do servidor
while ($data_le=mysqli_fetch_array($exe_le)) {
$le++;

// dados da tarefa
$id_taf_b = $data_le['id'];
$leitor = $data_le['leitor'];
$portaria = $data_le['portaria'];
$linha_ini = $data_le['linha_inicial'];
$limit_ini = $data_le['limit_inicial'];
$limit_max = $data_le['limit_itens'];

$ip_leitor = $data_le['ip'];
$le_ip = $ip_leitor;

echo "id_taf $id_taf_b / le $leitor ";

$ar_ids_us = array();

// pega 10 usuarios nao cadastrados neste leitor
$sql_usle = " SELECT `id_server` FROM `ac_users` WHERE `portaria` = '".$portaria."' AND `id_server` > '".$linha_ini."' AND `status` = '0' ORDER BY id_server ASC limit ".$limit_ini.",".$limit_max." ";
$exe_usle = mysqli_query($con_ac, $sql_usle);
$tot_usle = mysqli_num_rows($exe_usle);

if ( $tot_usle > 0 ) {


$uk = 0;
while ($data_usle=mysqli_fetch_array($exe_usle)) {
$uk++;

// dados dos usuarios
$us_id = $data_usle['id_server'];

$ar_ids_us[] = $us_id;

} // fim do while usuarios

$quais_ids = implode(",", $ar_ids_us);
echo " / $quais_ids ";


mysqli_query($con_ac, " UPDATE `ac_tarefas_b` SET `qids` = '$quais_ids' WHERE `ac_tarefas_b`.`id` = '".$id_taf_b."' ");


echo "<p>";

} // fim do if achou não sincronizados


} // fim do while

$tstamp_fim = time();
$tstamp_dif = $tstamp_fim-$tstamp_ini;

echo "<p>";
echo "T Ini $tstamp_ini <br>";
echo "T Fim $tstamp_fim <br>";
echo "T DIF $tstamp_dif segundos <br>";


?>
