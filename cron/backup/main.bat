@echo off

rem Aguardar 10 segundos (ou o tempo necessário) antes de iniciar os scripts
timeout /t 10 /nobreak >nul

echo Iniciando script1.bat em segundo plano
start script1.bat

echo Iniciando script2.bat em segundo plano
start script2.bat

echo.
echo Scripts iniciados.
pause

