@echo off
echo ===============================================
echo   Comprehensive Filament Component Fix
echo ===============================================
cd /d "D:\laragon\www\ESS-Laravel-12"

echo.
echo [1/12] Clearing all caches completely...
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan optimize:clear

echo.
echo [2/12] Publishing Filament Support views...
php artisan vendor:publish --tag=filament-views --force

echo.
echo [3/12] Publishing Filament Forms views...
php artisan vendor:publish --tag=filament-forms-views --force

echo.
echo [4/12] Publishing Filament Tables views...
php artisan vendor:publish --tag=filament-tables-views --force

echo.
echo [5/12] Publishing Filament Panels views...
php artisan vendor:publish --tag=filament-panels-views --force

echo.
echo [6/12] Publishing Filament Actions views...
php artisan vendor:publish --tag=filament-actions-views --force

echo.
echo [7/12] Publishing Filament Infolists views...
php artisan vendor:publish --tag=filament-infolists-views --force

echo.
echo [8/12] Publishing Filament Widgets views...
php artisan vendor:publish --tag=filament-widgets-views --force

echo.
echo [9/12] Publishing Filament Notifications views...
php artisan vendor:publish --tag=filament-notifications-views --force

echo.
echo [10/12] Running Filament upgrade...
php artisan filament:upgrade

echo.
echo [11/12] Reinstalling Filament assets...
php artisan filament:assets

echo.
echo [12/12] Final optimization...
php artisan optimize

echo.
echo ===============================================
echo   Comprehensive fix completed!
echo ===============================================
echo.
echo Testing application...
php artisan about
echo.
pause
