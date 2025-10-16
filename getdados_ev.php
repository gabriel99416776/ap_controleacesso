<?php

usleep(200000);

$path_base = 'c:/xampp/htdocs/';

include($path_base . '/ap_controleacesso/bd.php');

$today_data = date("Y-m-d");
$today_hora = date("H:i:s");

$limit_ids = 10;

// Watchdog: limpa em_execucao travados há mais de 5 min
$sql_watchdog = "
    UPDATE `ac_user_sync`
    SET `status` = 'nao', `u_exec_time` = NULL
    WHERE `status` = 'em_execucao'
    AND u_exec_time < (UNIX_TIMESTAMP() - 300)
";
mysqli_query($con_ac, $sql_watchdog);
echo "####### Watchdog: em_execucao antigos resetados. #######\n";

// Busca evento ativo
$sql_ev = "SELECT * FROM `ac_evento` WHERE `ativo` = 'sim' ORDER BY id DESC LIMIT 1";
$exe_ev = mysqli_query($con_ac, $sql_ev) or die("Erro no banco de dados!");
$tot_ev = mysqli_num_rows($exe_ev);
$data_ev = mysqli_fetch_array($exe_ev);

if ($tot_ev == 0) {
    echo "Nenhum Evento Ativo no Momento \n";
    exit;
}

$id_evento = $data_ev['id'];

// Busca leitores do evento
$sql_le = "SELECT * FROM `ac_leitores` WHERE `evento` = '$id_evento' AND `ativo` = 'sim' ORDER BY id ASC";
$exe_le = mysqli_query($con_ac, $sql_le);
$tot_le = mysqli_num_rows($exe_le);

if ($tot_le == 0) {
    echo "Nenhum Leitor Ativo para este Evento. \n";
    exit;
}

$le = 0;

while ($data_le = mysqli_fetch_array($exe_le)) {
    $le++;

    $id_leitor = $data_le['id'];
    $porta_leitor = $data_le['portaria'];

    echo "\nLeitor $id_leitor (Portaria $porta_leitor): \n";

    // 1️⃣ Primeiro, selecionar os IDs com FOR UPDATE para evitar corrida
    mysqli_begin_transaction($con_ac);


    //// INSERCAO
    $sql_usle = "
        SELECT `id_user` 
        FROM `ac_user_sync` 
        WHERE `id_leitor` = '$id_leitor' 
        AND `status` = 'nao' 
        ORDER BY `id_user` ASC 
        LIMIT $limit_ids
        FOR UPDATE
    ";
    $exe_usle = mysqli_query($con_ac, $sql_usle);
    $tot_usle = mysqli_num_rows($exe_usle);

    if ($tot_usle > 0) {

        $ar_ids_us = array();

        while ($data_usle = mysqli_fetch_array($exe_usle)) {
            $us_id = $data_usle['id_user'];
            $ar_ids_us[] = $us_id;
        }

        // Proteção
        if (count($ar_ids_us) == 0) {
            echo "Nenhum ID válido encontrado. Pulando este leitor.\n";
            mysqli_commit($con_ac);
            continue;
        }

        $quais_ids = implode(",", $ar_ids_us);

        echo "Enviando IDs: $quais_ids\n";

        // 2️⃣ Atualiza os registros para em_execucao COM timestamp
        $sql_update_exec = "
            UPDATE `ac_user_sync`
            SET `status` = 'em_execucao', `u_exec_time` = UNIX_TIMESTAMP()
            WHERE `id_leitor` = '$id_leitor'
            AND `id_user` IN ($quais_ids)
        ";
        mysqli_query($con_ac, $sql_update_exec) or die("Erro ao atualizar status em_execucao!");

        // 3️⃣ Insere nova tarefa B (não precisa mais checar duplicidade)
        $sql_in_b = "
            INSERT INTO `ac_tarefas_b` 
            (`id`, `leitor`, `portaria`, `qids`, `u_exec`, `u_exec_data`, `u_exec_hora`, `f_exec`, `f_exec_data`, `f_exec_hora`, `c_exec`, `c_exec_data`, `c_exec_hora`) 
            VALUES 
            (NULL, '$id_leitor', '$porta_leitor', '$quais_ids', 'nao', NULL, '', 'nao', NULL, '', 'nao', NULL, '')
        ";
        $res_in_b = mysqli_query($con_ac, $sql_in_b) or die("Erro ao inserir tarefa B!");

        if ($res_in_b) {

            echo "Nova tarefa B inserida.\n";

            // Recupera o ID da tarefa B recém inserida
            $id_tarefa_b = mysqli_insert_id($con_ac);

            // 4️⃣ Após inserir corretamente na ac_tarefas_b, marca como SIM na ac_user_sync
            $sql_update_final = "
            UPDATE `ac_user_sync`
            SET `status` = 'sim', `id_tarefasb` = '$id_tarefa_b', `u_exec_time` = UNIX_TIMESTAMP()
            WHERE `id_leitor` = '$id_leitor'
            AND `id_user` IN ($quais_ids)
            ";
            $res_update_final = mysqli_query($con_ac, $sql_update_final);
        }

        mysqli_commit($con_ac);
    } else {
        echo "Nenhum ID pendente.\n";
        mysqli_commit($con_ac);
    }

    echo "\n";
}
