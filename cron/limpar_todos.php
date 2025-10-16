<?php
$path_base = 'c:/wamp64/www/';
require_once $path_base . 'ap_controleacesso/ibras_functions.php';


$db_host = '127.0.0.1';
$db_user = 'root';
$db_pass = ''; 
$db_name = 'ap_controleacesso';
$db_table = 'ac_leitores'; 
$db_field_ip = 'ip';    
$condicao = "ativo = 1";

// credenciais do leitor (se ibras_dellusers precisa)
$le_us = "admin";
$le_pw = "10101993@1993";

$mysqli = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($mysqli->connect_errno) {
    echo "Erro ao conectar DB: " . $mysqli->connect_error . PHP_EOL;
    exit(1);
}


$sql = "SELECT {$db_field_ip} AS ip FROM {$db_table} WHERE {$condicao}";
if (!($res = $mysqli->query($sql))) {
    echo "Erro na query: " . $mysqli->error . PHP_EOL;
    exit(1);
}

$contador = 0;
while ($row = $res->fetch_assoc()) {
    $ip = trim($row['ip']);
    if (empty($ip)) continue;
    // Chama a função que remove usuários do leitor
    $result = ibras_dellusers($ip, $le_us, $le_pw);
    
    $contador++;
    
    echo "$contador - Limpando leitor $ip => $result\n";
    // pequena pausa entre leitores para não sobrecarregar
    sleep(1);
}
$mysqli->close();
