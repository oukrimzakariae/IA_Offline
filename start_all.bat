@echo off
REM === Lancer l'API Python avec le modèle v0.2 Q4_K_M ===
if not exist "mistral_api\models\mistral-7b-instruct-v0.2.Q4_K_M.gguf" (
    echo [ERREUR] Le modèle mistral-7b-instruct-v0.2.Q4_K_M.gguf est introuvable dans mistral_api\models\
    echo Veuillez le télécharger depuis : https://huggingface.co/TheBloke/Mistral-7B-Instruct-v0.2-GGUF
    pause
    exit /b
)

REM === Vérification de torch et CUDA ===
start cmd /k "cd mistral_api && python -c "import torch; print('[INFO] torch version:', torch.__version__); print('[INFO] CUDA dispo:', torch.cuda.is_available()); print('[INFO] GPU:', torch.cuda.get_device_name(0) if torch.cuda.is_available() else 'Aucun')" && python start_api.py"

REM === Lancer le serveur Laravel ===
start cmd /k "php artisan serve"

REM === Lancer la compilation front (Vite) ===
start cmd /k "npm run dev"

REM === Message de confirmation ===
echo Tous les services sont en cours de démarrage...
pause 