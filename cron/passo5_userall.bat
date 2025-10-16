@echo off
echo Este é o leitor1.bat

:LOOP

rem

C:\wamp64\bin\php\php8.3.14\php.exe C:\wamp64\www\ap_controleacesso\cron\exec_tarefa_b_users_run_all.php

goto :LOOP


