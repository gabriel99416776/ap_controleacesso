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
echo "Watchdog executado.\n";

// pega tarefas b
$sql_le = "
    SELECT `ac_tarefas_b`.`id`, `ac_leitores`.`ip`, `ac_tarefas_b`.`leitor`, `ac_tarefas_b`.`qids`, `ac_tarefas_b`.`portaria`, `ac_tarefas_b`.`u_exec`
    FROM `ac_tarefas_b`
    INNER JOIN `ac_leitores` ON `ac_tarefas_b`.`leitor` = `ac_leitores`.`id`
    WHERE `ac_tarefas_b`.`u_exec` = 'nao'
    AND `ac_tarefas_b`.`qids` != ''
    AND `ac_tarefas_b`.`leitor` = '1'
    ORDER BY `ac_tarefas_b`.`id` ASC
    LIMIT 0, $qlim
";

$exe_le = mysqli_query($con_ac, $sql_le);
$tot_le = mysqli_num_rows($exe_le);

if ($tot_le == 0) {
    echo "Nenhuma Tarefa Encontrada.\n";
    exit;
}

echo "\n";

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
} // fim while

$tstamp_fim = time();
$tstamp_dif = $tstamp_fim - $tstamp_ini;

echo "\n";
echo "T Ini $tstamp_ini \n";
echo "T Fim $tstamp_fim \n";
echo "T EXEC $tstamp_dif segundos \n";
