@echo off
cd /d "D:\laragon\www\ESS-Laravel-12"
php artisan route:clear
php artisan config:clear
php artisan cache:clear
echo Routes and cache cleared successfully!
pause
