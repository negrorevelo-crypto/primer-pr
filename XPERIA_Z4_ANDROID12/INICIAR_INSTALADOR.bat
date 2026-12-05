@echo off
rem Lanzador del instalador asistido Xperia Z4 Tablet -> LineageOS 19.1
rem No modifica la directiva de ejecucion del sistema: solo la omite para este proceso.
cd /d "%~dp0"
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0Instalador_Z4.ps1"
pause
