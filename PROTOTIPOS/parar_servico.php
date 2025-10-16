<?php
$nomeServico = "ap_cacesso"; // Substitua pelo nome real do serviço
exec("net stop $nomeServico", $output, $retorno);

if ($retorno === 0) {
    echo "Serviço parado com sucesso.";
} else {
    echo "Erro ao parar o serviço.";
}

?>

