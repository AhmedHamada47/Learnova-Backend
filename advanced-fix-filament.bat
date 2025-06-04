@echo off
echo ===============================================
echo   Advanced Filament Component Fix
echo ===============================================
cd /d "D:\laragon\www\ESS-Laravel-12"

echo.
echo [1/8] Clearing all Laravel caches...
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

echo.
echo [2/8] Clearing Filament component cache...
php artisan filament:cache-components --clear

echo.
echo [3/8] Republishing Filament assets...
php artisan filament:assets

echo.
echo [4/8] Publishing all Filament views...
php artisan vendor:publish --provider="Filament\FilamentServiceProvider" --force
php artisan vendor:publish --provider="Filament\Support\FilamentServiceProvider" --force

echo.
echo [5/8] Publishing Filament panel views...
php artisan vendor:publish --tag=filament-panels-views --force

echo.
echo [6/8] Running Filament upgrade...
php artisan filament:upgrade

echo.
echo [7/8] Rebuilding Filament component cache...
php artisan filament:cache-components

echo.
echo [8/8] Final optimization...
php artisan optimize

echo.
echo ===============================================
echo   Advanced fix completed!
echo ===============================================
echo.
echo Testing the application...
php artisan about
echo.
pause
