@echo off
echo ================================================================
echo Testing GP-ESS AI Student Insights - Accuracy Matrices
echo ================================================================
echo.

REM Change to the correct directory
cd /d "C:\laragon\www\gp-ess-full\ai_student_insights_service"

REM Check if Python is available
python --version >nul 2>&1
if errorlevel 1 (
    echo ERROR: Python is not available in PATH
    echo Please make sure Python is installed and added to PATH
    pause
    exit /b 1
)

REM Install required packages if needed
echo Installing/checking required packages...
pip install requests >nul 2>&1

echo.
echo Running accuracy matrix tests...
echo.

REM Run the test script
python test_accuracy_matrices.py

echo.
echo ================================================================
echo Test completed! Check the output above for results.
echo ================================================================
echo.

REM Keep window open
pause
