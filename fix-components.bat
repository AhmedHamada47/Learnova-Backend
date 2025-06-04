@echo off
echo ===============================================
echo   Targeted Filament Component Fix
echo ===============================================
cd /d "D:\laragon\www\ESS-Laravel-12"

echo.
echo [1/7] Clearing all view caches...
php artisan view:clear

echo.
echo [2/7] Clearing config cache...
php artisan config:clear

echo.
echo [3/7] Publishing Filament core views...
php artisan vendor:publish --tag=filament-views --force

echo.
echo [4/7] Publishing Filament panel views...
php artisan vendor:publish --tag=filament-panels-views --force

echo.
echo [5/7] Running Filament upgrade command...
php artisan filament:upgrade

echo.
echo [6/7] Rebuilding optimized files...
php artisan optimize:clear
php artisan optimize

echo.
echo [7/7] Testing component resolution...
php artisan about

echo.
echo ===============================================
echo   Component fix completed!
echo   Try accessing your Filament panels now.
echo ===============================================
echo.
echo If the issue persists, run: php artisan vendor:publish --all --force
echo.
pause
