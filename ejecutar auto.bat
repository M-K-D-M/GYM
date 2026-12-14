@echo off
title Iniciando Proyecto Forja Gym

start "" /min "C:\xampp\xampp-control.exe"
start "" /B "C:\xampp\apache_start.bat"
start "" /B "C:\xampp\mysql_start.bat"

timeout /t 3 /nobreak >nul

start "Servidor Laravel" /min powershell -NoExit -Command "Set-Location 'C:\Users\susyy\Documents\Proyecto Cruz GYM\forja'; $ini = (Resolve-Path .\php-local.ini).Path; $env:PHPRC = $ini; php -c $ini artisan serve --host=127.0.0.1 --port=8000 --no-reload"

start "Recordatorios Forja" /min powershell -NoExit -Command "Set-Location 'C:\Users\susyy\Documents\Proyecto Cruz GYM\forja'; $ini = (Resolve-Path .\php-local.ini).Path; $env:PHPRC = $ini; php -c $ini artisan schedule:work"

timeout /t 5 /nobreak >nul

start "" /max chrome "http://127.0.0.1:8000/"

exit
