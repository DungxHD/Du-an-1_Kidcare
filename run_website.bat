@echo off
title KiddieCare - Dang chay Web Server
chcp 65001 >nul
cls
echo ================================================================
echo       HE THONG PHONG KHAM CHUYEN KHOA NHI THONG MINH (KIDDIECARE)
echo ================================================================
echo.
echo [*] Dang khoi dong Web Server tai http://127.0.0.1:8080 ...
echo [*] Nhan Ctrl + C de tat may chu web.
echo.
set "PHP_BIN="
if exist "D:\Download\App\laragon\bin\php\php-8.3.37-Win32-vs16-x64\php.exe" (
    set "PHP_BIN=D:\Download\App\laragon\bin\php\php-8.3.37-Win32-vs16-x64\php.exe"
) else (
    for /f "delims=" %%i in ('where php') do set "PHP_BIN=%%i" & goto :found_php
)
:found_php
for %%F in ("%PHP_BIN%") do set "PHP_DIR=%%~dpF"
start http://127.0.0.1:8080
"%PHP_BIN%" -d extension_dir="%PHP_DIR%ext" -d extension=pdo_mysql -d extension=pdo_sqlite -d extension=mbstring -d extension=curl -d extension=openssl -S 127.0.0.1:8080 -t "%~dp0"
pause
