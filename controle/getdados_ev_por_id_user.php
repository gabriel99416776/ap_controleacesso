<?php

$path_base = $_SERVER['DOCUMENT_ROOT'];

// conecta ao bando de dados
include($path_base.'/ap_controleacesso/bd.php');

$today_data = date("Y-m-d");
$today_hora = date("H:i:s");

// verifica se tem evento ativo
$sql_ev = " SELECT * FROM `ac_evento` WHERE `ativo` = 'sim' order by id DESC limit 0,1 ";
$exe_ev = mysqli_query($con_ac, $sql_ev) or die("Erro no banco de dados!");
$tot_ev = mysqli_num_rows($exe_ev);
$data_ev = mysqli_fetch_array($exe_ev);

if ($tot_ev == 0) {
echo "Nenhum Evento Ativo no Momento";
exit;
}

$id_evento = $data_ev['id'];

// pega leitores deste evento
$sql_le = " SELECT *  FROM `ac_leitores` WHERE `evento` = '".$id_evento."' AND `ativo` = 'sim' order by id ASC ";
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
$ult_idusers = $data_le['u_idusers'];
$porta_leitor = $data_le['portaria'];

// pega 10 usuarios nao cadastrados neste leitor
$sql_usle = " SELECT * FROM `ac_users` WHERE `portaria` = '".$porta_leitor."' AND `id_server` > '".$ult_idusers."' AND `status` = 'white' ORDER BY id_server ASC limit 0,10; ";
$exe_usle = mysqli_query($con_ac, $sql_usle);
$tot_usle = mysqli_num_rows($exe_usle);

if ( $tot_usle > 0 ) {

while ($data_usle=mysqli_fetch_array($exe_usle)) {

// dados dos usuarios
$us_id = $data_usle['id_server'];
$us_nome = $data_usle['nome'];


} // fim do while usuarios

} // fim do if achou não sincronizados


} // fim do while



//echo "$today_data - $today_hora<p>";
//echo "t - $tot_ev / id - $id_evento<p>";
//echo time();

?>
