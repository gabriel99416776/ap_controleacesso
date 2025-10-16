<?php

$path_base = $_SERVER['DOCUMENT_ROOT'];

// conecta ao bando de dados
include($path_base.'/ap_controleacesso/bd.php');

$today_data = date("Y-m-d");
$today_hora = date("H:i:s");

// verifica se tem evento ativo
$sql_a = " SELECT *  FROM `ac_tarefas_a` WHERE `executado` = 'nao' limit 0,1; ";
$exe_a = mysqli_query($con_ac, $sql_a) or die("Erro no banco de dados!");
$tot_a = mysqli_num_rows($exe_a);
$data_a = mysqli_fetch_array($exe_a);

if ($tot_a == 0) {
echo "Nenhuma Tarefa no Momento";
exit;
}

$id_taf_a = $data_a['id'];
$leitor = $data_a['leitor'];
$portaria = $data_a['portaria'];
$l_inicial = $data_a['l_inicial'];

$max_limit = 10;

$total_linhas = $data_a['l_total'];
$qtd_taf_b = ceil($total_linhas/$max_limit);

// update na tarefa a
mysqli_query($con_ac, " UPDATE `ac_tarefas_a` SET `executado` = 'emp' WHERE `ac_tarefas_a`.`id` = '".$id_taf_a."' ");

$qini = 0;
for ($i = 1; $i <= $qtd_taf_b; $i++) {

// insere na tarefa b
$sql_in_b = " INSERT INTO `ac_tarefas_b` (`id`, `leitor`, `portaria`, `linha_inicial`, `limit_inicial`, `limit_itens`, `u_exec`, `u_exec_data`, `u_exec_hora`, `f_exec`, `f_exec_data`, `f_exec_hora`, `c_exec`, `c_exec_data`, `c_exec_hora`) VALUES (NULL, '".$leitor."', '".$portaria."', '".$l_inicial."', '".$qini."', '".$max_limit."', 'nao', NULL, '', 'nao', NULL, '', 'nao', NULL, '') ";
$exe_in_b = mysqli_query($con_ac, $sql_in_b);

echo "I $i / INI $qini ";
echo "<p>";

$qini += 10;
}

// update na tarefa a
mysqli_query($con_ac, " UPDATE `ac_tarefas_a` SET `executado` = 'sim', `exec_data` = '".$today_data."', `exec_hora` = '".$today_hora."' WHERE `ac_tarefas_a`.`id` = '".$id_taf_a."' ");


?>
