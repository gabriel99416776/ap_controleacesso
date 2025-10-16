<?php
//exec('start /B calc.exe', $output, $retorno);
//exec('C:\xampp\htdocs\ap_controleacesso\cron\script3at.lnk', $output, $retorno);
exec("net start ap_cacesso", $output, $retorno);

echo "r - $retorno / <p>";

print_r($output);

?>
