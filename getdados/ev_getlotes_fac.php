<?php

$tstamp_ini = microtime(true);

//sleep(1);
usleep(100000);

$path_base = 'c:/wamp64/www/';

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
           `ac_tarefas_l`.`att_server_fac`, MIN(`ac_tarefas_l`.`att_local_fac`) AS att_local_fac, `ac_evento`.`ativo` 
    FROM `ac_tarefas_l` 
    INNER JOIN `ac_evento` ON `ac_tarefas_l`.`evento` = `ac_evento`.`id` 
    WHERE `ac_evento`.`ativo` = 'sim'
    GROUP BY `ac_tarefas_l`.`idlote` 
    ORDER BY `ac_tarefas_l`.`att_local_fac` ASC 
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
    $att_server = $dat_tl['att_server_fac'];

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


    $url = "https://semax.eurekha.com.br/byface/f_inglotes_facn.php?ev=$lt_eventoext&lote=$lt_id&u_tstamp=$att_server&f_limit=$limit&validos=sim";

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
            $sql_uptl = "UPDATE `ac_tarefas_l` SET `att_local_fac` = '$tstamp_local' WHERE `idlote` = $lt_id";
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
                    $u_nfc = $value['nfc'] ?? '';
                    $u_setor = $value['setor'] ?? '';
                    $u_basefoto = $value['basefoto'] ?? '';
                    $u_tipo = ($value['tipo'] == "facial") ? "foto" : ($value['tipo'] ?? '');
                    $u_tstamp = $value['tstamp'] ?? time();

                    // UPSERT na ac_users
                    $sql_inuser = "
INSERT INTO `ac_users` 
(`id_server`, `evento`, `evext`, `setor`, `idlote`, `portaria`, `ref_ext`, `status`, `nome`, `qrcode`, `nfc`, `foto64`, `tipo`, `entrou`, `uacesso`, `uatt_user`, `uatt_ing`) 
VALUES 
(NULL, '$lt_evento', '$lt_eventoext', '$u_setor', '$lt_id', '$imp_portaria', '$u_seq', '0', '$u_nome', '$u_qrcode', '$u_nfc', '$u_basefoto', '$u_tipo', 'nao', '0', '$u_tstamp', '$u_tstamp') 
ON DUPLICATE KEY UPDATE 
`evento` = '$lt_evento',
`evext` = '$lt_eventoext',
`setor` = '$u_setor',
`idlote` = '$lt_id',
`status` = '0',
`nome` = '$u_nome',
`qrcode` = '$u_qrcode',
`foto64` = '$u_basefoto',
`tipo` = '$u_tipo',
`entrou` = 'nao',
`uatt_user` = '$u_tstamp',
`uatt_ing` = '$u_tstamp'
";

                    if (!mysqli_query($con_ac, $sql_inuser)) {
                        echo "Erro INSERT ac_users: " . mysqli_error($con_ac) . "\n";
                    } else {
                        // PEGAR ID do user (para sync)
                        $id_user = mysqli_insert_id($con_ac);
                        if ($id_user == 0) {
                            // Já existia — pegar o id pelo SELECT
                            $sql_get_id = "SELECT id FROM ac_users WHERE ref_ext = '$u_seq' AND idlote = '$lt_id' LIMIT 1";
                            $res_id = mysqli_query($con_ac, $sql_get_id);
                            $row_id = mysqli_fetch_array($res_id);
                            $id_user = $row_id['id'] ?? 0;
                        }

                        // INSERIR ac_user_sync para todos leitores da portaria
                        if ($id_user > 0) {
                            ///////// INICIO
                            // === INSERE AC_USER_SYNC PARA CADA PORTARIA ===
                            foreach ($ar_portarias as $portaria) {

                                $sql_sync_insert = "
INSERT IGNORE INTO ac_user_sync (id_user, id_leitor)
SELECT '$id_user', id
FROM ac_leitores
WHERE portaria = '$portaria' AND ativo = 'sim'
";
                                if (!mysqli_query($con_ac, $sql_sync_insert)) {
                                    echo "Erro INSERT ac_user_sync: " . mysqli_error($con_ac) . "\n";
                                }
                            } // fim do foreach
                            //////// FIM
                        }
                    }

                    // Atualiza timestamp da tarefa
                    $tstamp_local = time();
                    $sql_uptl = "UPDATE `ac_tarefas_l` SET `att_server_fac` = '$u_tstamp', `att_local_fac` = '$tstamp_local' WHERE `idlote` = $lt_id";
                    if (!mysqli_query($con_ac, $sql_uptl)) {
                        echo "Erro UPDATE att_server_fac: " . mysqli_error($con_ac) . "\n";
                    }
                } // foreach

                $tstamp_fim = microtime(true);
                $tstamp_dif = $tstamp_fim - $tstamp_ini;

                $t_dif_seg = floor($tstamp_dif);
                $t_dif_ms  = round(($tstamp_dif - $t_dif_seg) * 1000);

                echo "### LOTE $lt_id | ITENS $qtd_itens | PORTARIAS $imp_portaria | OK. $t_dif_seg s ( $t_dif_ms ms )\n";
                //
            } else {

                $tstamp_fim = microtime(true);
                $tstamp_dif = $tstamp_fim - $tstamp_ini;

                $t_dif_seg = floor($tstamp_dif);
                $t_dif_ms  = round(($tstamp_dif - $t_dif_seg) * 1000);

                echo "### LOTE $lt_id | ITENS $qtd_itens | PORTARIAS $imp_portaria | OK. $t_dif_seg s ( $t_dif_ms ms ) \n";

                // resultado zero
                $tstamp_local = time();
                $sql_uptl = "UPDATE `ac_tarefas_l` SET `att_local_fac` = '$tstamp_local' WHERE `idlote` = $lt_id";
                if (!mysqli_query($con_ac, $sql_uptl)) {
                    echo "Erro UPDATE att_local_fac (zero): " . mysqli_error($con_ac) . "\n";
                }
            }
        }
    } else {
        echo "Erro de servidor $httpCode\n";
    }
}
