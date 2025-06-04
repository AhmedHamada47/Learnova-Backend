@echo off
echo ===============================================
echo   Fixing FilamentLanguageSwitch Error
echo ===============================================
cd /d "D:\laragon\www\ESS-Laravel-12"

echo.
echo [1/4] Clearing config cache...
php artisan config:clear

echo.
echo [2/4] Clearing route cache...
php artisan route:clear

echo.
echo [3/4] Clearing view cache...
php artisan view:clear

echo.
echo [4/4] Testing application...
php artisan about

echo.
echo ===============================================
echo   Language switch fix completed!
echo ===============================================
echo.
echo Try accessing your application now.
pause
