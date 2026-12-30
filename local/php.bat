@echo off
rem Ubica PHP y carga la configuracion de local\php.ini. No modifica el PHP instalado.
set "RAIZ=%~dp0.."
for %%I in ("%RAIZ%") do set "RAIZ=%%~fI"
set "PHP_EXE="
if exist "C:\php\php.exe" set "PHP_EXE=C:\php\php.exe"
if not defined PHP_EXE for /f "delims=" %%I in ('where php 2^>nul') do if not defined PHP_EXE set "PHP_EXE=%%I"
if not defined PHP_EXE (
  echo No se encontro PHP. Instala PHP 8.3 o superior en C:\php
  exit /b 1
)
for %%I in ("%PHP_EXE%") do set "PHP_EXT=%%~dpIext"
set "PHPRC=%RAIZ%\local"
set "PHP_CA=%RAIZ%\local\cacert.pem"
"%PHP_EXE%" "%RAIZ%\local\comprobar.php"
exit /b %errorlevel%
