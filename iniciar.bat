@echo off
setlocal
title Ahorro Peru - http://localhost:8090
cd /d "%~dp0"
call "%~dp0local\php.bat"
if errorlevel 1 goto error
if not exist ".env" (
  copy /y "local\env.ejemplo" ".env" >nul
  "%PHP_EXE%" artisan key:generate --force
  if errorlevel 1 goto error
)
if not exist "database\database.sqlite" type nul > "database\database.sqlite"
"%PHP_EXE%" artisan migrate --force
if errorlevel 1 goto error
"%PHP_EXE%" artisan ahorro:cargar
if errorlevel 1 goto error
echo.
echo   Sitio:  http://localhost:8090
echo   Panel:  http://localhost:8090/panel
echo   Para apagarlo, cierra esta ventana.
echo.
start "" http://localhost:8090
cd public
"%PHP_EXE%" -S 127.0.0.1:8090 "..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php"
:error
echo.
echo El sitio se detuvo. Si hay un error arriba, copialo.
pause
