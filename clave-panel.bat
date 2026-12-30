@echo off
setlocal
title Ahorro Peru - clave del panel
cd /d "%~dp0"
call "%~dp0local\php.bat"
if errorlevel 1 goto fin
if not exist ".env" (
  echo Primero ejecuta iniciar.bat
  goto fin
)
"%PHP_EXE%" artisan panel:clave --guardar
:fin
echo.
pause
