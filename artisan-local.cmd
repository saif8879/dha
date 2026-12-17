@echo off
setlocal
cd /d "%~dp0"
rem Run against the existing Dhanode Docker preview without changing global PHP or .env.
set "phpdir="
for /d %%D in ("%LOCALAPPDATA%\Microsoft\WinGet\Packages\PHP.PHP.8.3_*") do (
    if exist "%%D\ext\php_pdo_pgsql.dll" set "phpdir=%%D"
)
if not defined phpdir (
    echo PHP 8.3 with pdo_pgsql was not found. Use docker exec dhanode-local-web php artisan instead. 1>&2
    exit /b 1
)
set "DB_HOST=127.0.0.1"
set "DB_PORT=5433"
set "REDIS_HOST=127.0.0.1"
"%phpdir%\php.exe" -n -d "extension_dir=%phpdir%\ext" -d extension=pdo_pgsql -d extension=mbstring -d extension=openssl -d extension=fileinfo -d extension=curl scripts\artisan-local.php %*
exit /b %errorlevel%
