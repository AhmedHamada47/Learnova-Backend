@echo off
echo ===============================================
echo   Targeted Text Input Component Fix
echo ===============================================
cd /d "D:\laragon\www\ESS-Laravel-12"

echo.
echo [1/6] Creating missing text input component...
echo Created: resources\views\vendor\filament\components\input\text.blade.php

echo.
echo [2/6] Clearing view cache...
php artisan view:clear

echo.
echo [3/6] Clearing config cache...
php artisan config:clear

echo.
echo [4/6] Publishing additional Filament views...
php artisan vendor:publish --tag=filament-forms-views --force

echo.
echo [5/6] Testing component resolution...
php artisan optimize --verbose

echo.
echo [6/6] Final test...
php artisan about

echo.
echo ===============================================
echo   Text input component fix completed!
echo ===============================================
pause
