<?php

$path_base = $_SERVER['DOCUMENT_ROOT'];

// conecta ao bando de dados
include($path_base.'/ap_controleacesso/bd.php');

$today_data = date("Y-m-d");
$today_hora = date("H:i:s");


for ($i = 45001; $i <= 65000; $i++) {
    echo $i;
    echo "<br>";

$sq_in = " INSERT INTO `ac_users` (`id_server`, `evento`, `portaria`, `ref_ext`, `status`, `nome`, `qrcode`, `nfc`, `foto64`, `tipo`, `entrou`, `uacesso`, `uatt_user`, `uatt_ing`) VALUES (NULL, '1', '1', '1525$i', '0', 'TESTE4$i', '301010$i', '', '', 'qr', 'nao', '0', '1702944950', '1702944950') ";
$exe_le = mysqli_query($con_ac, $sq_in);

}

?>
