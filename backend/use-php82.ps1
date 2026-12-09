# Jalankan dengan dot-sourcing di PowerShell:  . .\use-php82.ps1
$php82Dir = "C:\laragon\bin\php\php-8.2.25-nts-Win32-vs16-x64"
$composerDir = "C:\laragon\bin\composer"
$mysqlDir = "C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin"

$env:PATH = "$php82Dir;$composerDir;$mysqlDir;" + $env:PATH
Write-Host "Environment sesi ini telah diarahkan ke PHP 8.2.25 Laragon:" -ForegroundColor Green
php -v | Select-Object -First 1
