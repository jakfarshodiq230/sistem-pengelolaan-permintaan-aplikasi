@echo off
SET "PATH=C:\laragon\bin\php\php-8.2.25-nts-Win32-vs16-x64;C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin;%PATH%"
cd /d "%~dp0"
echo Menjalankan server Laravel 11 dengan PHP 8.2.25 di http://0.0.0.0:8000 ...
php artisan serve --host=0.0.0.0 --port=8000
