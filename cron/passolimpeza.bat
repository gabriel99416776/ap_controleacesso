@echo off
REM Ajuste o caminho do PHP CLI se necessário
set "PHP_EXE=C:\wamp64\bin\php\php8.3.14\php.exe"
REM Caminho do script PHP (coloque ambos no mesmo diretório ou ajuste aqui)
set "SCRIPT=%~dp0limpar_todos.php"

if not exist "%PHP_EXE%" (
  echo PHP nao encontrado em %PHP_EXE%. Ajuste o caminho no .bat.
  pause
  exit /b 1
)

echo Executando limpeza de leitores via PHP CLI...
"%PHP_EXE%" "%SCRIPT%"
pause
