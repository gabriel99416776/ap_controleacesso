<?php

$tstamp_ini = microtime(true);

$path_base = 'c:/wamp64/www/';

// conecta ao banco de dados
include($path_base . '/ap_controleacesso/bd.php');

// functions intelbras
include($path_base . '/ap_controleacesso/ibras_functions.php');

$today_data = date("Y-m-d");
$today_hora = date("H:i:s");

$leitor_id = $argv[1] ?? null;

if (!$leitor_id) {
    echo "ERRO: Leitor não informado!\n";
    exit;
}

echo "Rodando para LEITOR $leitor_id\n";

$qlim = 10;
//$qlim = 1;

// dados do leitor
$le_us = "admin";
$le_pw = "10101993@1993";

// Watchdog: limpa f_exec e c_exec travados
$sql_watchdog = "
    UPDATE `ac_tarefas_b`
    SET `f_exec` = 'nao', `c_exec` = 'nao'
    WHERE (
        (`f_exec` = 'em_execucao' AND UNIX_TIMESTAMP(CONCAT(f_exec_data, ' ', f_exec_hora)) < (UNIX_TIMESTAMP() - 300))
        OR
        (`c_exec` = 'em_execucao' AND UNIX_TIMESTAMP(CONCAT(c_exec_data, ' ', c_exec_hora)) < (UNIX_TIMESTAMP() - 300))
    )
";
mysqli_query($con_ac, $sql_watchdog);
//echo "Watchdog executado.\n";

// pega tarefas b
$sql_le = "
    SELECT 
        ac_tarefas_b.id, 
        ac_leitores.ip, 
        ac_tarefas_b.leitor, 
        ac_tarefas_b.qids, 
        ac_tarefas_b.portaria,
        ac_tarefas_b.f_exec,
        ac_tarefas_b.c_exec,
        ac_tarefas_b.f_exec_data,
        ac_tarefas_b.f_exec_hora,
        ac_tarefas_b.c_exec_data,
        ac_tarefas_b.c_exec_hora
    FROM ac_tarefas_b
    INNER JOIN ac_leitores ON ac_tarefas_b.leitor = ac_leitores.id
    WHERE ac_tarefas_b.u_exec = 'sim'
    AND (ac_tarefas_b.f_exec = 'nao' OR ac_tarefas_b.c_exec = 'nao')
    AND ac_tarefas_b.qids != ''
    AND ac_tarefas_b.leitor = '$leitor_id'
    ORDER BY ac_tarefas_b.id ASC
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

    $id_taf_b = $data_le['id'];
    $leitor = $data_le['leitor'];
    $portaria = $data_le['portaria'];
    $qids = $data_le['qids'];
    $ip_leitor = $data_le['ip'];
    $le_ip = $ip_leitor;

    echo "id_taf $id_taf_b / le $leitor ";

    // Protege: marca em_execucao
    if ($data_le['f_exec'] == 'nao') {
        mysqli_query($con_ac, "
            UPDATE `ac_tarefas_b`
            SET `f_exec` = 'em_execucao', `f_exec_data` = '$today_data', `f_exec_hora` = '$today_hora'
            WHERE `id` = '$id_taf_b'
        ");
    }
    if ($data_le['c_exec'] == 'nao') {
        mysqli_query($con_ac, "
            UPDATE `ac_tarefas_b`
            SET `c_exec` = 'em_execucao', `c_exec_data` = '$today_data', `c_exec_hora` = '$today_hora'
            WHERE `id` = '$id_taf_b'
        ");
    }

    // Pega usuários
    $sql_usle = "
        SELECT `id_server`, `tipo`, `foto64`, `qrcode`, `nfc`
        FROM `ac_users`
        WHERE `id_server` IN ($qids)
    ";
    $exe_usle = mysqli_query($con_ac, $sql_usle);
    $tot_usle = mysqli_num_rows($exe_usle);

    if ($tot_usle > 0) {

        $ar_usersfoto = array();
        $ar_userscard = array();

        while ($data_usle = mysqli_fetch_array($exe_usle)) {

            $us_id    = $data_usle['id_server'];
            $us_tipo  = $data_usle['tipo'];
            $foto_raw = $data_usle['foto64'];
            $foto_raw = str_replace('data:image/jpeg;base64,', '', $foto_raw);
            $foto_raw = str_replace(' ', '+', $foto_raw);
            $us_qrcode = $data_usle['qrcode'];
            $us_nfc    = $data_usle['nfc'];

            if ($us_tipo == "foto") {
                $ar_usersfoto[] = array(
                    "UserID" => $us_id,
                    "PhotoData" => [$foto_raw]
                );
                $ar_userscard[] = array(
                    "UserID"   => $us_id,
                    "CardNo"   => $us_qrcode,
                    "CardType" => 0,
                    "CardStatus" => 0
                );
                // para nfc diferente de vazio
                if ($us_nfc != '') {
                    $ar_userscard[] = array(
                        "UserID"   => $us_id,
                        "CardNo"   => $us_nfc,
                        "CardType" => 0,
                        "CardStatus" => 0
                    );
                } // fim do nfc
            }

            if ($us_tipo == "qr") {
                $ar_userscard[] = array(
                    "UserID"   => $us_id,
                    "CardNo"   => $us_qrcode,
                    "CardType" => 0,
                    "CardStatus" => 0
                );
                // para nfc diferente de vazio
                if ($us_nfc != '') {
                    $ar_userscard[] = array(
                        "UserID"   => $us_id,
                        "CardNo"   => $us_nfc,
                        "CardType" => 0,
                        "CardStatus" => 0
                    );
                } // fim do nfc
            }
        } // fim while users

        // --- FOTOS ---
        if (count($ar_usersfoto) > 0) {

            $insert_fotos = ibras_addface($le_ip, $le_us, $le_pw, $ar_usersfoto);
            $limp_fotos = preg_replace('/\s+/u', '', $insert_fotos);

            echo " / RT_FT $limp_fotos";

            if ($limp_fotos == "OK") {
                mysqli_query($con_ac, "
                    UPDATE `ac_tarefas_b`
                    SET `f_exec` = 'sim', `f_exec_erro` = 'nao', `f_exec_erro_cod` = '', `f_exec_erro_tstamp` = '0'
                    WHERE `id` = '$id_taf_b'
                ");
            } else {
                $tstamp_a = time();
                mysqli_query($con_ac, "
                    UPDATE `ac_tarefas_b`
                    SET `f_exec` = 'sim', `f_exec_erro` = 'sim', `f_exec_erro_cod` = '$limp_fotos', `f_exec_erro_tstamp` = '$tstamp_a'
                    WHERE `id` = '$id_taf_b'
                ");
            }
        } elseif (count($ar_usersfoto) == 0) {
            // não tem foto
            mysqli_query($con_ac, "
                UPDATE `ac_tarefas_b`
                SET `f_exec` = 'sim', `f_exec_erro` = 'nao', `f_exec_erro_cod` = '', `f_exec_erro_tstamp` = '0'
                WHERE `id` = '$id_taf_b'
            ");
        }

        // --- QR CODE / NFC ---
        if (count($ar_userscard) > 0) {

            $houveErro = false;
            $ultimoRetorno = "OK";

                $keych = 0;

            // Envia no máximo 10 por requisição
            foreach (array_chunk($ar_userscard, 10) as $lote_cards) {

                $keych++;

                $insert_card = ibras_addcard($le_ip, $le_us, $le_pw, $lote_cards);
                $limp_card = preg_replace('/\s+/u', '', $insert_card);
                echo " / RT_CR_$keych $limp_card ";

                $ultimoRetorno = $limp_card;
                if ($limp_card !== "OK") {
                    $houveErro = true;
                    break; // se a API reclamar, para aqui
                }

                //usleep(200 * 1000); // (opcional) 200ms entre lotes
            }

            if (!$houveErro) {
                mysqli_query($con_ac, "
            UPDATE `ac_tarefas_b`
            SET `c_exec`='sim', `c_exec_erro`='nao', `c_exec_erro_cod`='', `c_exec_erro_tstamp`='0'
            WHERE `id`='$id_taf_b'
        ");
            } else {
                $tstamp_b = time();
                mysqli_query($con_ac, "
            UPDATE `ac_tarefas_b`
            SET `c_exec`='sim', `c_exec_erro`='sim', `c_exec_erro_cod`='$ultimoRetorno', `c_exec_erro_tstamp`='$tstamp_b'
            WHERE `id`='$id_taf_b'
        ");
            }
        } else {
            // não tem card
            mysqli_query($con_ac, "
        UPDATE `ac_tarefas_b`
        SET `c_exec`='sim', `c_exec_erro`='nao', `c_exec_erro_cod`='', `c_exec_erro_tstamp`='0'
        WHERE `id`='$id_taf_b'
    ");
        }

        ///// FIM DO QR CODE NFC

    } else {
        echo "IDs não encontrados. Limpando tarefa.\n";
        // Marca tudo como ok
        mysqli_query($con_ac, "
            UPDATE `ac_tarefas_b`
            SET `f_exec` = 'sim', `f_exec_erro` = 'nao', `f_exec_erro_cod` = '', `f_exec_erro_tstamp` = '0',
                `c_exec` = 'sim', `c_exec_erro` = 'nao', `c_exec_erro_cod` = '', `c_exec_erro_tstamp` = '0'
            WHERE `id` = '$id_taf_b'
        ");
    }

    echo "\n";
} // fim while

$tstamp_fim = microtime(true);
$tstamp_dif = $tstamp_fim - $tstamp_ini;

// Separar segundos e ms
$t_ini_seg = floor($tstamp_ini);
$t_ini_ms  = round(($tstamp_ini - $t_ini_seg) * 1000);

$t_fim_seg = floor($tstamp_fim);
$t_fim_ms  = round(($tstamp_fim - $t_fim_seg) * 1000);

$t_dif_seg = floor($tstamp_dif);
$t_dif_ms  = round(($tstamp_dif - $t_dif_seg) * 1000);

// Exibir
echo "\n";
echo "T Ini $t_ini_seg seg ($t_ini_ms ms)\n";
echo "T Fim $t_fim_seg seg ($t_fim_ms ms)\n";
echo "T EXEC $t_dif_seg seg $t_dif_ms ms\n";
