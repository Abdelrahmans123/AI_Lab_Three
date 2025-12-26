@echo off
echo ========================================
echo   AI Reminder Agent - Starting Server
echo ========================================
echo.

REM Check if PHP is installed
php --version >nul 2>&1
if errorlevel 1 (
    echo [ERROR] PHP is not installed or not in PATH!
    echo.
    echo Please install PHP from: https://www.php.net/downloads
    echo Or install XAMPP/WAMP which includes PHP.
    echo.
    pause
    exit /b 1
)

echo [INFO] PHP is installed
echo.

REM Check if .env file exists
if not exist ".env" (
    echo [WARNING] .env file not found!
    echo.
    echo Please create a .env file with your configuration:
    echo   GEMINI_API_KEY=your_api_key_here
    echo   EMAIL_FROM=your_email@gmail.com
    echo   EMAIL_TO=recipient@gmail.com
    echo   SMTP_HOST=smtp.gmail.com
    echo   SMTP_PORT=587
    echo   SMTP_USERNAME=your_email@gmail.com
    echo   SMTP_PASSWORD=your_app_password
    echo.
    echo You can copy .env.example to .env and update it.
    echo.
    pause
)

REM Start PHP built-in server
echo [INFO] Starting PHP server on http://localhost:8000
echo.
echo ========================================
echo   Server is running!
echo   Open: http://localhost:8000
echo   Press Ctrl+C to stop the server
echo ========================================
echo.

php -S localhost:8000

pause
