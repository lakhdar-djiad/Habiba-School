@echo off
setlocal EnableDelayedExpansion
chcp 65001 >nul
title Habiba School - Sauvegarde de la base de donnees

rem Se placer dans le dossier du projet (fonctionne depuis C:\laragon\www\habiba_school ou ailleurs)
cd /d "%~dp0"

rem --- Recherche de PHP : PATH d'abord, puis installation Laragon ---
set "PHP_BIN="
where php >nul 2>&1
if !errorlevel! EQU 0 (
    set "PHP_BIN=php"
) else (
    for /d %%D in ("C:\laragon\bin\php\php-*") do (
        if exist "%%D\php.exe" set "PHP_BIN=%%D\php.exe"
    )
)

if not defined PHP_BIN (
    echo [ERREUR] PHP introuvable. Demarrez Laragon ou ajoutez PHP au PATH.
    if /I not "%~1"=="/silent" pause
    exit /b 1
)

if not exist "backups" mkdir "backups"

echo ============================================================
echo   Habiba School - Sauvegarde de la base habiba_school
echo ============================================================
"%PHP_BIN%" "scripts\backup_db.php"
set "RESULT=!errorlevel!"

if !RESULT! NEQ 0 (
    echo.
    echo [ERREUR] La sauvegarde a echoue. Verifiez que MySQL est demarre dans Laragon.
)

rem Utiliser "backup_db.bat /silent" pour le Planificateur de taches (pas de pause)
if /I not "%~1"=="/silent" pause
exit /b !RESULT!
