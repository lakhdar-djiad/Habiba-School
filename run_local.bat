@echo off
title Habiba School - Demarrage Local
echo ==========================================
echo   Habiba School - Logiciel de Gestion
echo ==========================================
echo.

echo [1/3] Nettoyage du cache Laravel...
php artisan config:clear
php artisan route:clear
php artisan view:clear
echo.

echo [2/3] Verification et migration de la base de donnees...
php artisan migrate:fresh --seed
echo.

echo [3/3] Demarrage du serveur local...
echo Le site sera accessible sur : http://127.0.0.1:8000
echo Appuyez sur Ctrl+C pour arreter le serveur.
echo.

start "" "http://127.0.0.1:8000"
php artisan serve
