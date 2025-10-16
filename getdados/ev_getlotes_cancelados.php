<?php

$tstamp_ini = microtime(true);

//sleep(1);
usleep(100000);

$path_base = 'c:/xampp/htdocs/';

// conecta ao bando de dados
include($path_base . '/ap_controleacesso/bd.php');

$today_data = date("Y-m-d");
$today_hora = date("H:i:s");
$tstamp_local = time();

$limit = 20;

// Definir tempo máximo total de execução (ex: 50s)
$stop_time = time() + 50;

/// acentos
function limpa_nome($string)
{
    $string = mb_convert_encoding($string, 'UTF-8', 'UTF-8, ISO-8859-1, ASCII');

    $string = @iconv('UTF-8', 'ASCII//TRANSLIT', $string);

    if ($string === false) {
        $string = '';
    }

    $string = preg_replace('/[^A-Za-z0-9 ]/', '', $string);
    $string = preg_replace('/\s+/', ' ', $string);
    $string = trim($string);

    return $string;
}


// verifica se tem evento ativo
$sql_tl = "
    SELECT `ac_tarefas_l`.`id`, `ac_tarefas_l`.`idlote`, `ac_tarefas_l`.`portaria`, `ac_tarefas_l`.`evento`, `ac_tarefas_l`.`evext`, 
        `ac_tarefas_l`.`att_server_can`, MIN(`ac_tarefas_l`.`att_local_can`) AS att_local_can, `ac_evento`.`ativo` 
    FROM `ac_tarefas_l` 
    INNER JOIN `ac_evento` ON `ac_tarefas_l`.`evento` = `ac_evento`.`id` 
    WHERE `ac_evento`.`ativo` = 'sim' 
    GROUP BY `ac_tarefas_l`.`idlote` 
    ORDER BY `ac_tarefas_l`.`att_local_can` ASC 
    LIMIT 1
";


$exe_tl = mysqli_query($con_ac, $sql_tl) or die("Erro no banco de dados!");
$tot_tl = mysqli_num_rows($exe_tl);

if ($tot_tl == 0) {
    echo "Nenhum Lote de Evento Ativo\n";
    exit;
}

while ($dat_tl = mysqli_fetch_array($exe_tl)) {

    $lt_id = $dat_tl['idlote'];
    $lt_evento = $dat_tl['evento'];
    $lt_eventoext = $dat_tl['evext'];
    $att_server = $dat_tl['att_server_can'];

    /// PEGA AS PORTARIAS

    $sql_portarias = "
    SELECT DISTINCT portaria
    FROM ac_tarefas_l
    WHERE idlote = $lt_id
    ";

    $exe_portarias = mysqli_query($con_ac, $sql_portarias) or die("Erro no banco de dados!");

    $ar_portarias = [];
    while ($data_port = mysqli_fetch_array($exe_portarias)) {
        $ar_portarias[] = $data_port['portaria'];
    }

    $imp_portaria = implode(",", $ar_portarias);

    ////////////////////////////////////////


    $url = "http://semax.eurekha.com.br/byface/f_inglotes_facn.php?ev=$lt_eventoext&lote=$lt_id&u_tstamp=$att_server&f_limit=$limit&validos=nao";

    $curl = curl_init();

    curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'GET',
    ));

    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

    curl_close($curl);

    if ($httpCode == 200) {

        $dados = json_decode($response, true);

        if ($dados === null) {

            $tstamp_local = time();
            $sql_uptl = "UPDATE `ac_tarefas_l` SET `att_local_can` = '$tstamp_local' WHERE `idlote` = $lt_id";
            mysqli_query($con_ac, $sql_uptl) or die("Erro no banco de dados!");

            echo "Erro ao decodificar o JSON.\n";
            echo $response . "\n\n";
            exit;
        } else {

            $qtd_itens = $dados['qtd_res'];

            if (intval($qtd_itens) > 0) {

                $uitem_tstamp = $dados['utstamp_server'];

                foreach ($dados['tkts'] as $key => $value) {

                    if (time() > $stop_time) {
                        echo "Tempo limite atingido, encerrando.\n";
                        exit;
                    }

                    $u_seq = $value['seq'];
                    $u_nome_raw = $value['nome'] ?? '';
                    $u_nome = limpa_nome($u_nome_raw);

                    $u_qrcode = $value['qrcode'] ?? '';
                    $u_setor = $value['setor'] ?? '';
                    $u_tipo = ($value['tipo'] == "facial") ? "foto" : ($value['tipo'] ?? '');
                    $u_tstamp = $value['tstamp'] ?? time();

                    // PEGAR ID do user (para sync)
                    $sql_get_id = "SELECT id_server FROM ac_users WHERE ref_ext = '$u_seq' AND idlote = '$lt_id' LIMIT 1";
                    $res_id = mysqli_query($con_ac, $sql_get_id);
                    $row_id = mysqli_fetch_array($res_id);
                    $id_user = $row_id['id_server'] ?? 0;

                    if ($id_user > 0) {

                        // 1️⃣ checa se foi sincronizado (status sim ou em_execucao)
                        $sql_check_sync = "
        SELECT COUNT(*) as total
        FROM ac_user_sync
        WHERE id_user = '$id_user'
        AND status IN ('sim', 'em_execucao')
    ";

                        $res_check_sync = mysqli_query($con_ac, $sql_check_sync);
                        $row_check_sync = mysqli_fetch_array($res_check_sync);
                        $total_sync = $row_check_sync['total'] ?? 0;

                        if ($total_sync > 0) {
                            // 2️⃣ JÁ FOI sincronizado → MARCA PARA CANCELAR
                            $sql_update_cancelar = "
            UPDATE ac_user_sync
            SET cancelar = 'sim'
            WHERE id_user = '$id_user'
            AND status IN ('sim', 'em_execucao')
        ";
                            if (mysqli_query($con_ac, $sql_update_cancelar)) {
                                echo ">> CANCELAR = sim para id_user $id_user (ref_ext $u_seq)\n";
                            } else {
                                echo "!! ERRO ao marcar CANCELAR para id_user $id_user: " . mysqli_error($con_ac) . "\n";
                            }
                        } else {
                            // 3️⃣ NÃO sincronizado → DELETA da ac_user_sync
                            $sql_delete_sync = "
            DELETE FROM ac_user_sync
            WHERE id_user = '$id_user'
            AND status = 'nao'
        ";
                            if (mysqli_query($con_ac, $sql_delete_sync)) {
                                echo ">> REMOVIDO de ac_user_sync id_user $id_user (ref_ext $u_seq), não estava sincronizado\n";
                            } else {
                                echo "!! ERRO ao remover de ac_user_sync id_user $id_user: " . mysqli_error($con_ac) . "\n";
                            }
                        }

                        // Se passou na checagem → INSERE em ac_users_can
                        $sql_inuser_can = "
INSERT INTO `ac_users_can` 
(`id_server`, `id_server_pg`, `evento`, `evext`, `setor`, `idlote`, `portaria`, `ref_ext`, `status`, `nome`, `qrcode`, `nfc`, `tipo`, `deletado`, `uatt_ing`) 
VALUES 
(NULL, '$id_user', '$lt_evento', '$lt_eventoext', '$u_setor', '$lt_id', '$imp_portaria', '$u_seq', '0', '$u_nome', '$u_qrcode', '', '$u_tipo', 'nao', '$u_tstamp') 
ON DUPLICATE KEY UPDATE 
`id_server_pg` = '$id_user',
`evento` = '$lt_evento',
`evext` = '$lt_eventoext',
`setor` = '$u_setor',
`idlote` = '$lt_id',
`status` = '0',
`nome` = '$u_nome',
`qrcode` = '$u_qrcode',
`tipo` = '$u_tipo',
`deletado` = 'nao',
`uatt_ing` = '$u_tstamp'
";
                        if (!mysqli_query($con_ac, $sql_inuser_can)) {
                            echo "!! ERRO INSERT ac_users_can: " . mysqli_error($con_ac) . "\n";
                        } else {
                            echo ">> Inserido/Atualizado em ac_users_can id_user $id_user (ref_ext $u_seq)\n";
                        }

                    } else {
                        echo "!! ERRO: ingresso ref_ext $u_seq NÃO existe em ac_users → NÃO insere em ac_users_can\n";
                        // IMPORTANTE: se não existe, você pode dar um continue para NÃO INSERIR na ac_users_can
                        continue;
                    }
                } // foreach

                // === ATUALIZA SEMPRE o att_local_can + att_server_can depois do foreach ===
                $tstamp_local = time();
                $sql_uptl = "
    UPDATE `ac_tarefas_l` 
    SET 
        `att_local_can` = '$tstamp_local',
        `att_server_can` = '$uitem_tstamp'
    WHERE `idlote` = $lt_id
";
                if (!mysqli_query($con_ac, $sql_uptl)) {
                    echo "Erro UPDATE att_local_can + att_server_can: " . mysqli_error($con_ac) . "\n";
                } else {
                    echo ">> att_local_can + att_server_can atualizado para LOTE $lt_id (uitem_tstamp $uitem_tstamp)\n";
                }

                $tstamp_fim = microtime(true);
                $tstamp_dif = $tstamp_fim - $tstamp_ini;

                $t_dif_seg = floor($tstamp_dif);
                $t_dif_ms  = round(($tstamp_dif - $t_dif_seg) * 1000);

                echo "LOTE $lt_id | ITENS $qtd_itens | OK. $t_dif_seg s ( $t_dif_ms ms )\n";
                //
            } else {

                $tstamp_fim = microtime(true);
                $tstamp_dif = $tstamp_fim - $tstamp_ini;

                $t_dif_seg = floor($tstamp_dif);
                $t_dif_ms  = round(($tstamp_dif - $t_dif_seg) * 1000);

                echo "LOTE $lt_id | ITENS $qtd_itens | OK. $t_dif_seg s ( $t_dif_ms ms )\n";

                // resultado zero
                $tstamp_local = time();
                $sql_uptl = "UPDATE `ac_tarefas_l` SET `att_local_can` = '$tstamp_local' WHERE `idlote` = $lt_id";
                if (!mysqli_query($con_ac, $sql_uptl)) {
                    echo "Erro UPDATE att_local_can (zero): " . mysqli_error($con_ac) . "\n";
                }
            }
        }
    } else {
        echo "Erro de servidor $httpCode\n";
    }
}


// Busca registros que ainda estão com deletado = 'nao'
$sql_busca_can = "SELECT id_server, id_server_pg, ref_ext FROM ac_users_can WHERE deletado = 'nao'";
$res_busca_can = mysqli_query($con_ac, $sql_busca_can);
$tot_busca_can = mysqli_num_rows($res_busca_can);

if ($tot_busca_can > 0) {
    while ($row_can = mysqli_fetch_array($res_busca_can)) {

        $id_server = $row_can['id_server'];
        $id_server_pg = $row_can['id_server_pg'];
        $ref_ext = $row_can['ref_ext'];

        // Verifica se ainda existe na ac_user_sync
        $sql_check_sync = "
            SELECT COUNT(*) as total 
            FROM ac_user_sync 
            WHERE id_user = '$id_server_pg'
        ";
        $res_check_sync = mysqli_query($con_ac, $sql_check_sync);
        $row_check_sync = mysqli_fetch_array($res_check_sync);
        $total_sync = $row_check_sync['total'] ?? 0;

        if ($total_sync != 0) {

            // Não existe mais — DELETA da ac_users
            $sql_delete_can = "
            DELETE FROM ac_users 
            WHERE id_server = '$id_server_pg'
            ";

            if (mysqli_query($con_ac, $sql_delete_can)) {

                // Agora atualiza ac_users_can
                $sql_update_can = "
                 UPDATE ac_users_can 
                 SET deletado = 'sim',
                deletado_data = '$today_data',
                deletado_hora = '$today_hora'
                WHERE id_server = '$id_server' ";

                mysqli_query($con_ac, $sql_update_can);
                //

            }
        }
        //

    } // fim while
}

echo "\n-- $tot_busca_can -- VERIFICAÇÃO DE REGISTROS DELETADOS ---\n";
