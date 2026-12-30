@echo off
setlocal
title Ahorro Peru - actualizar
cd /d "%~dp0"
call "%~dp0local\php.bat"
if errorlevel 1 goto fin
"%PHP_EXE%" artisan ahorro:revisar
"%PHP_EXE%" artisan ahorro:sbs
:fin
echo.
pause
