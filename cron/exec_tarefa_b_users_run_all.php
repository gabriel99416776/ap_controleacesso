<?php

$path_base = 'c:/xampp/htdocs/';

// conecta ao banco de dados
include($path_base . '/ap_controleacesso/bd.php');

// functions intelbras
include($path_base . '/ap_controleacesso/ibras_functions.php');

$today_data = date("Y-m-d");
$today_hora = date("H:i:s");

$tstamp_ini = time();
$qlim = 100;

// dados do leitor
$le_us = "admin";
$le_pw = "10101993@1993";

// Watchdog: limpa u_exec travados
$sql_watchdog = "
    UPDATE `ac_tarefas_b`
    SET `u_exec` = 'nao'
    WHERE `u_exec` = 'em_execucao'
    AND UNIX_TIMESTAMP(CONCAT(u_exec_data, ' ', u_exec_hora)) < (UNIX_TIMESTAMP() - 300)
";
mysqli_query($con_ac, $sql_watchdog);

// Watchdog: limpa c_exec travados (cancelamento)
$sql_watchdog_cancel = "
    UPDATE `ac_user_sync`
    SET `cancelar` = 'sim', `c_exec_time` = 0
    WHERE `cancelar` = 'em_execucao'
    AND c_exec_time < (UNIX_TIMESTAMP() - 300)
";
mysqli_query($con_ac, $sql_watchdog_cancel);

echo "Watchdog executado.\n";

echo "\n--- PROCESSANDO INSERCAO ---\n";

// pega tarefas b
$sql_le = "
    SELECT `ac_tarefas_b`.`id`, `ac_leitores`.`ip`, `ac_tarefas_b`.`leitor`, `ac_tarefas_b`.`qids`, `ac_tarefas_b`.`portaria`, `ac_tarefas_b`.`u_exec`
    FROM `ac_tarefas_b`
    INNER JOIN `ac_leitores` ON `ac_tarefas_b`.`leitor` = `ac_leitores`.`id`
    WHERE `ac_tarefas_b`.`u_exec` = 'nao'
    AND `ac_tarefas_b`.`qids` != ''
    ORDER BY `ac_tarefas_b`.`id` ASC
    LIMIT 0, $qlim
";

$exe_le = mysqli_query($con_ac, $sql_le);
$tot_le = mysqli_num_rows($exe_le);

if ($tot_le == 0) {
    echo "Nenhuma Tarefa Encontrada.\n";
}

echo "\n";

// === LOOP DE INSERÇÃO ===
while ($data_le = mysqli_fetch_array($exe_le)) {

    // dados da tarefa
    $id_taf_b = $data_le['id'];
    $leitor = $data_le['leitor'];
    $portaria = $data_le['portaria'];
    $qids = $data_le['qids'];
    $ip_leitor = $data_le['ip'];
    $le_ip = $ip_leitor;

    echo "id_taf $id_taf_b / le $leitor ";

    // Protege: marca em_execucao
    mysqli_query($con_ac, "
        UPDATE `ac_tarefas_b`
        SET `u_exec` = 'em_execucao', `u_exec_data` = '$today_data', `u_exec_hora` = '$today_hora'
        WHERE `id` = '$id_taf_b'
    ");

    // Pega usuários
    $sql_usle = "SELECT `id_server`, `nome` FROM `ac_users` WHERE `id_server` IN ($qids)";
    $exe_usle = mysqli_query($con_ac, $sql_usle);
    $tot_usle = mysqli_num_rows($exe_usle);

    if ($tot_usle > 0) {

        $ar_users = array();

        while ($data_usle = mysqli_fetch_array($exe_usle)) {

            $ar_users[] = array(
                "UserID"    => $data_usle['id_server'],
                "UserName"  => $data_usle['nome'],
                "UserType"  => 0,
                "Authority" => 2,
                "TimeSections" => [255],
                "ValidFrom" => "2019-01-02 00:00:00",
                "ValidTo"   => "2037-01-02 01:00:00"
            );
        }

        // Envia pro leitor
        $insert_usuarios = ibras_addusers($le_ip, $le_us, $le_pw, $ar_users);

        echo " / RT $insert_usuarios\n";

        if (trim($insert_usuarios) == "OK") {
            // Marca como concluído
            mysqli_query($con_ac, "
                UPDATE `ac_tarefas_b`
                SET `u_exec` = 'sim'
                WHERE `id` = '$id_taf_b'
            ");
        } else {
            echo "ERRO no envio, manter como em_execucao para retry.\n";
        }
    } else {
        echo "IDs não encontrados! Limpando tarefa.\n";
        // Marca como concluído mesmo se não achou (para não travar a fila)
        mysqli_query($con_ac, "
            UPDATE `ac_tarefas_b`
            SET `u_exec` = 'sim'
            WHERE `id` = '$id_taf_b'
        ");
    }
} // fim while insercao

// === BLOCO CANCELAMENTO ===
echo "\n--- PROCESSANDO CANCELAMENTO ---\n";

$sql_cancel = "
    SELECT 
        `ac_user_sync`.`id`, 
        `ac_user_sync`.`id_user`, 
        `ac_leitores`.`ip`, 
        `ac_user_sync`.`id_leitor`
    FROM `ac_user_sync`
    INNER JOIN `ac_leitores` ON `ac_user_sync`.`id_leitor` = `ac_leitores`.`id`
    INNER JOIN `ac_tarefas_b` ON `ac_user_sync`.`id_tarefasb` = `ac_tarefas_b`.`id`
    WHERE `ac_user_sync`.`cancelar` = 'sim'
    AND `ac_user_sync`.`id_tarefasb` != '0'
    AND `ac_tarefas_b`.`u_exec` = 'sim'
    ORDER BY `ac_user_sync`.`id_user` ASC
    LIMIT 1
    FOR UPDATE
";

mysqli_begin_transaction($con_ac);

$exe_cancel = mysqli_query($con_ac, $sql_cancel);
$tot_cancel = mysqli_num_rows($exe_cancel);

if ($tot_cancel > 0) {

    $data_cancel = mysqli_fetch_array($exe_cancel);
    $us_id_sync = $data_cancel['id'];
    $us_id_cancel = $data_cancel['id_user'];
    $id_leitor = $data_cancel['id_leitor'];
    $le_ip = $data_cancel['ip'];

    echo "Cancelando ID $us_id_cancel no leitor $id_leitor\n";

    // Marca em_execucao
    $sql_update_cancel_exec = "
        UPDATE `ac_user_sync`
        SET `cancelar` = 'em_execucao', `c_exec_time` = UNIX_TIMESTAMP()
        WHERE `id` = '$us_id_sync'
    ";
    mysqli_query($con_ac, $sql_update_cancel_exec);

    mysqli_commit($con_ac);

    // Envia cancelamento pro leitor
    $cancel_user = ibras_deluser_ind($le_ip, $le_us, $le_pw, $us_id_cancel);

    echo " / RT $cancel_user\n";

    if (trim($cancel_user) == "OK") {

        // Se OK, marca paa deletar da can
        //mysqli_query($con_ac, " UPDATE `ac_user_sync` SET `cancelar` = 'nao', `c_exec_time` = 0 WHERE `id_leitor` = '$id_leitor' AND `id_user` = '$us_id_cancel' ");

        // SE OK DELETA
        mysqli_query($con_ac, "
        DELETE FROM `ac_user_sync`
        WHERE `id` = '$us_id_sync'
    ");

        echo "Cancelamento concluído para ID $us_id_cancel\n";
    } else {
        echo "ERRO no cancelamento do ID $us_id_cancel — manter em_execucao para retry.\n";
    }
} else {
    mysqli_commit($con_ac);
    echo "Nenhum ID pendente para cancelamento.\n";
}

$tstamp_fim = time();
$tstamp_dif = $tstamp_fim - $tstamp_ini;

echo "\n";
echo "T Ini $tstamp_ini \n";
echo "T Fim $tstamp_fim \n";
echo "T EXEC $tstamp_dif segundos \n";
