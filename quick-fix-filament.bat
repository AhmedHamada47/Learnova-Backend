@echo off
echo ===============================================
echo   Quick Filament Component Fix
echo ===============================================
cd /d "D:\laragon\www\ESS-Laravel-12"

echo.
echo [1/4] Clearing view cache...
php artisan view:clear

echo.
echo [2/4] Re-publishing Filament views...
php artisan vendor:publish --tag=filament-views --force

echo.
echo [3/4] Clearing config cache...
php artisan config:clear

echo.
echo [4/4] Testing component resolution...
php artisan optimize

echo.
echo ===============================================
echo   Quick fix completed!
echo ===============================================
pause
