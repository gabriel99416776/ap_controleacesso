<?php
    $filepath = "C:/xampp/htdocs/ap_controleacesso/cron/counter.txt";
    $i = file_get_contents($filepath);
    $i = (int) $i;
    echo $i;
    echo "\n";
    $i++;
    file_put_contents($filepath, $i);
?>
