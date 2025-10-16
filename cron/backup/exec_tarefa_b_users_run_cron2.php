<?php

$path_base = 'c:/xampp/htdocs/';

// conecta ao bando de dados
include($path_base.'/ap_controleacesso/bd.php');

// functions intelbras
include($path_base.'/ap_controleacesso/ibras_functions.php');

$today_data = date("Y-m-d");
$today_hora = date("H:i:s");

$tstamp_ini = time();
$qlim = 100;

//sleep(10);

// dados do leitor
$le_us = "admin";
$le_pw = "10101993@1993";

//$le_ip = "192.168.1.108";
//$le_us = "admin";
//$le_pw = "10101993@1993";

//$deleta_users = ibras_dellusers($le_ip,$le_us,$le_pw);
//exit;

// pega tarefas b
$sql_le = " SELECT `ac_tarefas_b`.`id`, `ac_leitores`.`ip`, `ac_tarefas_b`.`leitor`, `ac_tarefas_b`.`qids`, `ac_tarefas_b`.`portaria`, `ac_tarefas_b`.`linha_inicial`, `ac_tarefas_b`.`limit_inicial`, `ac_tarefas_b`.`limit_itens`, `ac_tarefas_b`.`u_exec` FROM `ac_tarefas_b` INNER JOIN `ac_leitores` ON `ac_tarefas_b`.`leitor` = `ac_leitores`.`id`  WHERE `ac_tarefas_b`.`u_exec` = 'nao' AND `ac_tarefas_b`.`leitor` = '2' ORDER BY `ac_tarefas_b`.`id` ASC limit 0,$qlim ";

$exe_le = mysqli_query($con_ac, $sql_le);
$tot_le = mysqli_num_rows($exe_le);

if ($tot_le == 0) {
echo "Nenhuma Tarefa Encontrada.";
exit;
}

echo "\n";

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
$qids = $data_le['qids'];

$ip_leitor = $data_le['ip'];
$le_ip = $ip_leitor;

echo "id_taf $id_taf_b / le $leitor";

// AQUI SALVAR OS IDS..
// pega 10 usuarios nao cadastrados neste leitor
$sql_usle = " SELECT `id_server`,`nome` FROM `ac_users` WHERE `id_server` IN ($qids) ";
$exe_usle = mysqli_query($con_ac, $sql_usle);
$tot_usle = mysqli_num_rows($exe_usle);

if ( $tot_usle > 0 ) {

$ar_users[$id_taf_b] = array();

$uk = 0;
while ($data_usle=mysqli_fetch_array($exe_usle)) {
$uk++;

// dados dos usuarios
$us_id = $data_usle['id_server'];
$us_nome = $data_usle['nome'];

         $ar_users[$id_taf_b][] = array(
         "UserID" => $data_usle['id_server'],
         "UserName" => $data_usle['nome'],
         "UserType" => 0,
         "Authority" => 2,
         "TimeSections" => [255],
         "ValidFrom" => "2019-01-02 00:00:00",
         "ValidTo" => "2037-01-02 01:00:00"
);

//echo "aqui $us_id $us_nome <p>";

} // fim do while usuarios

$ar_int = $ar_users[$id_taf_b];

//print_r($ar_int);
//echo "\n";
//echo json_encode(['UserList' => $ar_int]);
//echo "\n";
//$insert_usuarios = "NAO";

$insert_usuarios = ibras_addusers($le_ip, $le_us, $le_pw, $ar_int);

echo " / RT $insert_usuarios";
echo "\n";

if (trim($insert_usuarios) == "OK") {
// update na tarefa b
mysqli_query($con_ac, " UPDATE `ac_tarefas_b` SET `u_exec` = 'sim' WHERE `ac_tarefas_b`.`id` = '".$id_taf_b."' ");
}

} // fim do if achou n o sincronizados


} // fim do while

$tstamp_fim = time();
$tstamp_dif = $tstamp_fim-$tstamp_ini;

echo "\n";
echo "T Ini $tstamp_ini \n";
echo "T Fim $tstamp_fim \n";
echo "T EXEC $tstamp_dif segundos \n";

$ips = ($qlim*10)/$tstamp_dif;
$ips = number_format($ips, 2, '.', '');

$ipm = ($ips*60);
$ipm = number_format($ipm, 2, '.', '');

$iph = ($ipm*60);
$iph = number_format($iph, 2, '.', '');

echo "SEG $ips  \n";
echo "MIN $ipm  \n";
echo "HOR $iph  \n";

?>
