@echo off
echo Bem-vindo ao meu script batch!

REM Tarefa 1: Iniciar um programa em segundo plano
start notepad.exe

REM Tarefa 2: Iniciar outro programa em segundo plano
start calc.exe

REM Tarefa 3: Aguardar 5 segundos
timeout /t 5

REM Tarefa 4: Exibir uma mensagem
echo Todas as tarefas foram iniciadas!

REM Fim do script

