@echo off
cd /d "D:\laragon\www\ESS-Laravel-12"
echo Testing route fix...
php artisan route:list --name=locale
echo.
echo Testing for route conflicts...
php artisan about
echo.
echo If no errors appeared above, the route conflict is fixed!
pause
