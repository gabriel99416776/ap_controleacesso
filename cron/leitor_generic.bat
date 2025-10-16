@echo off
set leitor_id=%1

:LOOP
echo Rodando para LEITOR %leitor_id%

C:\wamp64\bin\php\php8.3.14\php.exe C:\wamp64\www\ap_controleacesso\cron\exec_tarefa_b_card_run_all.php %leitor_id%

goto :LOOP
