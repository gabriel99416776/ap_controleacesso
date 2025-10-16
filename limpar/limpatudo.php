<?php

$path_base = $_SERVER['DOCUMENT_ROOT'];

// conecta ao bando de dados
include($path_base.'/ap_controleacesso/bd.php');

// limpa portarias
mysqli_query($con_ac, " DELETE FROM `ac_portarias` ") or die("Erro no banco de dados!");

// limpa tarefas a
mysqli_query($con_ac, " DELETE FROM `ac_tarefas_a` ") or die("Erro no banco de dados!");

// limpa tarefas b
mysqli_query($con_ac, " DELETE FROM `ac_tarefas_b` ") or die("Erro no banco de dados!");

// limpa tarefas l
mysqli_query($con_ac, " DELETE FROM `ac_tarefas_l` ") or die("Erro no banco de dados!");

// limpa usuarios
mysqli_query($con_ac, " DELETE FROM `ac_users` ") or die("Erro no banco de dados!");



?>
