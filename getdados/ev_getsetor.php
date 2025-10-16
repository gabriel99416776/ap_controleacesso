<?php

$path_base = $_SERVER['DOCUMENT_ROOT'];

// conecta ao bando de dados
include($path_base.'/ap_controleacesso/bd.php');

$today_data = date("Y-m-d");
$today_hora = date("H:i:s");

// verifica se tem evento ativo
$sql_ev = " SELECT * FROM `ac_evento` WHERE `ativo` = 'sim' order by id DESC limit 0,1 ";
$exe_ev = mysqli_query($con_ac, $sql_ev) or die("Erro no banco de dados!");
$tot_ev = mysqli_num_rows($exe_ev);
$data_ev = mysqli_fetch_array($exe_ev);

if ($tot_ev == 0) {
echo "Nenhum Evento Ativo no Momento";
exit;
}

$id_evento = $data_ev['id'];
$id_evsis = $data_ev['idsis'];

/////////////// PEGA PORTARIAS

    $url = "https://efolia.net.br/admin/produtor/json/facial/f_setor.php?ev=".$id_evsis."";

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

    curl_close($curl);

    // Decodifica a resposta JSON em um array associativo
    $dados = json_decode($response, true);

    if ($dados === null) {
    echo 'Erro ao decodificar o JSON.';

    } else {
    
    // DELETA TODAS AS PORTARIAS DESTE EVENTO
    $sql_delportas = " DELETE FROM ac_setor WHERE `ac_setor`.`evento` = '".$id_evento."' ";
    $exe_delportas = mysqli_query($con_ac, $sql_delportas);
    
    
// CADASTRA PORTARIAS
    foreach ($dados as $key => $value) {
    
    //echo $dados[$key]
    $p_id = $value['id'];
    $p_nome = $value['name'];
    $p_evext = $value['evento'];
    $p_capacidade = $value['capacidade'];

    // insere na tarefa b
    $sql_portas = " INSERT INTO `ac_setor` (`id`, `evento`, `evext`, `nome`, `cap`) VALUES (".$p_id.", '".$id_evento."', '".$p_evext."', '".$p_nome."', '".$p_capacidade."') ";
    $exe_portas = mysqli_query($con_ac, $sql_portas);


    } // fim do foreach

    } // fim do encontrou dados


?>
