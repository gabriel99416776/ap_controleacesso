@echo off
echo Este é o script1.bat

:LOOP

rem Verificar o status do serviço
sc query ap_cacesso | find "RUNNING" >nul

if %errorlevel% equ 0 (

    rem
    C:\xampp\php\php.exe c:\xampp\htdocs\ap_controleacesso\cron\contador.php

) else (

    echo O serviço não está ativo. Encerrando o loop.
    goto :END_LOOP
)

goto :LOOP

:END_LOOP
echo Loop encerrado.

pause

