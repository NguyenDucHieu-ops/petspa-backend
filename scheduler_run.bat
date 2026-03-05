@echo off
setlocal enabledelayedexpansion

set PHP_PATH=C:\xampp\php\php.exe
set PROJECT_PATH=E:\xampp\htdocs\petspa-crm

cd /d %PROJECT_PATH%

"%PHP_PATH%" artisan schedule:run
