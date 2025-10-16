<?php
$bd_ac = "ap_controleacesso"; /* nome do banco */
$user_ac = "root"; /* nome do usuário */
$pass_ac = ""; /* senha do usuário */
$host_ac = "localhost"; /* host do bd */
$con_ac = mysqli_connect("$host_ac","$user_ac","$pass_ac","$bd_ac") or die('Erro - Falha na Conexão vendas');
?>
