@echo off
echo ========================================
echo    Application IA Production - Mistral 7B
echo ========================================
echo.

echo [1/3] Verification de l'environnement...
echo.

REM Verifier PHP
php --version
if %errorlevel% neq 0 (
    echo ❌ PHP non trouve. Installez PHP 8.2+
    pause
    exit /b 1
)
echo ✅ PHP detecte

REM Verifier Composer
composer --version >nul 2>&1
if %errorlevel% neq 0 (
    echo ❌ Composer non trouve. Installez Composer
    pause
    exit /b 1
)
echo ✅ Composer detecte

REM Verifier Python
python --version >nul 2>&1
if %errorlevel% neq 0 (
    echo ❌ Python non trouve. Installez Python 3.8+
    pause
    exit /b 1
)
echo ✅ Python detecte

REM Verifier MySQL
mysql --version

echo.
echo [2/3] Demarrage de l'API Mistral...
echo.

REM Demarrer l'API Mistral en arriere-plan
cd mistral_api
python -m pip install -r requirements.txt
python start_api.py
cd ..

REM Attendre que l'API demarre
echo ⏳ Attente du demarrage de l'API Mistral...
timeout /t 10 /nobreak >nul

echo.
echo [3/3] Demarrage de Laravel...
echo.

REM Demarrer Laravel
echo 🌐 Application disponible sur: http://localhost:8000
echo 📡 API Mistral disponible sur: http://localhost:8001
echo 📖 Documentation API: http://localhost:8001/docs
echo.
echo ⏹️  Pour arreter: Ctrl+C
echo ========================================

C:\xampp\php\php.exe artisan --version

C:\xampp\php\php.exe artisan migrate
C:\xampp\php\php.exe artisan db:seed --class=ProductionHoraireSeeder

composer install

C:\xampp\php\php.exe artisan serve

pause