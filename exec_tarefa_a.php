<?php

sleep(2);

$path_base = 'c:/xampp/htdocs/';

// conecta ao bando de dados
include($path_base . '/ap_controleacesso/bd.php');

$today_data = date("Y-m-d");
$today_hora = date("H:i:s");

// verifica se tem tarefa A pendente
$sql_a = "SELECT * FROM ac_tarefas_a WHERE executado = 'nao' LIMIT 1";
$exe_a = mysqli_query($con_ac, $sql_a) or die("Erro no banco de dados!");
$tot_a = mysqli_num_rows($exe_a);

if ($tot_a == 0) {
    echo "Nenhuma Tarefa A no Momento\n";
    exit;
}

$data_a = mysqli_fetch_array($exe_a);

// dados da tarefa A
$id_taf_a = $data_a['id'];
$id_leitor = $data_a['leitor'];
$portaria = $data_a['portaria'];
$linha_inicial = $data_a['l_inicial'];
$l_ultima = $data_a['l_ultima'];
$total_linhas = $data_a['l_total'];

$max_limit = 10; // sempre 10 ids
$qtd_taf_b = ceil($total_linhas / $max_limit);

// marca tarefa A como em processamento
mysqli_query($con_ac, "UPDATE ac_tarefas_a SET executado = 'emp' WHERE id = '$id_taf_a'");

$qini = 0;

for ($i = 1; $i <= $qtd_taf_b; $i++) {

    // Monta os ids da Tarefa B (máximo 10 sempre)
    $sql_ids_batch = "
        SELECT us.id_user
        FROM ac_user_sync us
        INNER JOIN ac_users u ON us.id_user = u.id
        WHERE us.id_leitor = '$id_leitor'
        AND us.status = 'sim'
        AND u.id_server >= '$linha_inicial'
        AND u.id_server <= '$l_ultima'
        ORDER BY u.id_server ASC
        LIMIT $qini, 10
    ";

    $exe_ids_batch = mysqli_query($con_ac, $sql_ids_batch) or die("Erro no banco de dados!");
    $ar_ids_batch = [];

    while ($row = mysqli_fetch_assoc($exe_ids_batch)) {
        $ar_ids_batch[] = $row['id_user'];
    }

    $qids_str = implode(",", $ar_ids_batch);

    // Insere Tarefa B
    $sql_in_b = "
    INSERT INTO ac_tarefas_b 
    (id, leitor, portaria, linha_inicial, l_ultima, limit_inicial, limit_itens, qids, u_exec, u_exec_data, u_exec_hora, f_exec, f_exec_data, f_exec_hora, c_exec, c_exec_data, c_exec_hora) 
    VALUES 
    (NULL, '$id_leitor', '$portaria', '$linha_inicial', '$l_ultima', '$qini', '10', '$qids_str', 'nao', NULL, '', 'nao', NULL, '', 'nao', NULL, '')
    ";

    $exe_in_b = mysqli_query($con_ac, $sql_in_b) or die("Erro ao inserir Tarefa B!");

    echo "I $i / INI $qini / IDS: $qids_str <br>\n";

    $qini += 10;
}

// marca tarefa A como concluída
mysqli_query($con_ac, "
    UPDATE ac_tarefas_a 
    SET executado = 'sim', exec_data = '$today_data', exec_hora = '$today_hora' 
    WHERE id = '$id_taf_a'
");

echo "Tarefa A ID $id_taf_a concluída com sucesso.\n";

?>
