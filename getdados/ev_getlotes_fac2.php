<?php

//$path_base = $_SERVER['DOCUMENT_ROOT'];
$path_base = 'c:/xampp/htdocs/';

// conecta ao bando de dados
include($path_base.'/ap_controleacesso/bd.php');

$today_data = date("Y-m-d");
$today_hora = date("H:i:s");
$tstamp_local = time();

$limit = 10;

// verifica se tem evento ativo
$sql_tl = "SELECT `ac_tarefas_l`.`id`, `ac_tarefas_l`.`portaria`, `ac_tarefas_l`.`evento`, `ac_tarefas_l`.`evext`, `ac_tarefas_l`.`att_server_fac`, `ac_tarefas_l`.`att_local_fac`, `ac_evento`.`ativo` FROM `ac_tarefas_l` INNER JOIN `ac_evento` ON `ac_tarefas_l`.`evento` = `ac_evento`.`id` WHERE `ac_evento`.`ativo` = 'sim' ORDER BY `ac_tarefas_l`.`att_local_fac` ASC LIMIT 1";
$exe_tl = mysqli_query($con_ac, $sql_tl) or die("Erro no banco de dados!");
$tot_tl = mysqli_num_rows($exe_tl);

if ($tot_tl == 0) {
    echo "Nenhum Lote Encontrado";
    exit;
}

while ($dat_tl = mysqli_fetch_array($exe_tl)) {
    $lt_id = $dat_tl['id'];
    $lt_evento = $dat_tl['evento'];
    $lt_eventoext = $dat_tl['evext'];
    $lt_portaria = $dat_tl['portaria'];
    $att_server = $dat_tl['att_server_fac'];

    $url = "https://efolia.net.br/admin/produtor/json/facial/f_inglotes_fac.php?ev=".$lt_eventoext."&lote=".$lt_id."&u_tstamp=".$att_server."&f_limit=".$limit."";
    echo "aqui $url ";
    exit;
    
    $curl = curl_init();

    curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'GET',
    ));

    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

    //echo $response;
    //exit;

    curl_close($curl);

    if ($httpCode == 200) {

    // Decodifica a resposta JSON em um array associativo
    $dados = json_decode($response, true);

    if ($dados === null) {
    $sql_uptl = " UPDATE `ac_tarefas_l` SET `att_server_fac` = '".$u_tstamp."', `att_local_fac` = '".$tstamp_local."' WHERE `ac_tarefas_l`.`id` = ".$lt_id." ";
    $exe_uptl = mysqli_query($con_ac, $sql_uptl) or die("Erro no banco de dados!");

    echo 'Erro ao decodificar o JSON.';
    exit;
    }

    //print_r($dados);

    $uitem_tstamp = $dados['utstamp_server'];
    $qtd_itens = $dados['qtd_res'];

    foreach ($dados['tkts'] as $key => $value) {
    
    $u_seq = $value['seq'];
    $u_nome = utf8_encode($value['nome']);
    $u_qrcode = $value['qrcode'];
    $u_basefoto = $value['basefoto'];
    $u_tipo = $value['tipo'];
    if ($u_tipo == "facial") { $u_tipo = "foto"; }
    $u_tstamp = $value['tstamp'];

    // INSERE NA TABELA USUARIOS
    $sql_inuser = " INSERT INTO `ac_users` (`id_server`, `evento`, `evext`, `portaria`, `ref_ext`, `status`, `nome`, `qrcode`, `nfc`, `foto64`, `tipo`, `entrou`, `uacesso`, `uatt_user`, `uatt_ing`) VALUES (NULL, '".$lt_evento."', '".$lt_eventoext."', '".$lt_portaria."', '".$u_seq."', '0', '".$u_nome."', '".$u_qrcode."', '', '".$u_basefoto."', '".$u_tipo."', 'nao', '0', '".$u_tstamp."', '".$u_tstamp."') ";
    $exe_inuser = mysqli_query($con_ac, $sql_inuser) or die("Erro no banco de dados!");

    /// UPDATE COM A ULTIMA DATA DE ATUALIZAÇÃO
    $sql_uptl = " UPDATE `ac_tarefas_l` SET `att_server_fac` = '".$u_tstamp."' WHERE `ac_tarefas_l`.`id` = ".$lt_id." ";
    $exe_uptl = mysqli_query($con_ac, $sql_uptl) or die("Erro no banco de dados!");

    } // fim do foreach
    

    } else {
    
    echo "erro de servidor $httpCode";
    
    } // fim do status 404 e similares


}



?>
