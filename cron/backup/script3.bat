@echo off
echo Este é o script3.bat

net start ap_cacesso

rem Verificar o status do serviço
sc query ap_cacesso | find "RUNNING" >nul
if %errorlevel% equ 0 (
    echo O serviço está ativo.
) else (
    echo O serviço não está ativo.
)

pause

