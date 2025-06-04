@echo off
echo ===============================================
echo   Fixing Filament Component Issue
echo ===============================================
cd /d "D:\laragon\www\ESS-Laravel-12"

echo.
echo [1/6] Clearing all Laravel caches...
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan event:clear

echo.
echo [2/6] Publishing Filament views and assets...
php artisan vendor:publish --tag=filament-views --force
php artisan vendor:publish --tag=filament-config --force
php artisan vendor:publish --tag=filament-translations --force

echo.
echo [3/6] Publishing Filament panels...
php artisan vendor:publish --tag=filament-panels-views --force
php artisan vendor:publish --tag=filament-panels-config --force

echo.
echo [4/6] Rebuilding application cache...
php artisan config:cache
php artisan route:cache

echo.
echo [5/6] Checking Filament installation...
php artisan about

echo.
echo [6/6] Testing application...
php artisan tinker --execute="echo 'Laravel is working!';"

echo.
echo ===============================================
echo   Fix completed! Try accessing your app now.
echo ===============================================
pause
