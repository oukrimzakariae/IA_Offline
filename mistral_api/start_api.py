#!/usr/bin/env python3
"""
Script de démarrage pour l'API Mistral 7B
"""

import os
import sys
import subprocess
import time
from pathlib import Path

def check_python_version():
    """Vérifie la version de Python"""
    if sys.version_info < (3, 8):
        print("❌ Python 3.8+ requis")
        return False
    print(f"✅ Python {sys.version_info.major}.{sys.version_info.minor} détecté")
    return True

def check_dependencies():
    """Vérifie et installe les dépendances"""
    print("📦 Vérification des dépendances...")
    
    try:
        import fastapi
        import uvicorn
        print("✅ FastAPI et Uvicorn installés")
    except ImportError:
        print("❌ FastAPI non installé. Installation...")
        subprocess.check_call([sys.executable, "-m", "pip", "install", "-r", "requirements.txt"])
    
    try:
        import llama_cpp
        print("✅ llama-cpp-python installé")
    except ImportError:
        print("❌ llama-cpp-python non installé. Installation...")
        subprocess.check_call([sys.executable, "-m", "pip", "install", "llama-cpp-python"])

def check_model():
    """Vérifie la présence du modèle Mistral"""
    model_path = os.getenv("MISTRAL_MODEL_PATH", "models/mistral-7b-instruct-v0.2.Q4_K_M.gguf")
    
    if os.path.exists(model_path):
        print(f"✅ Modèle trouvé: {model_path}")
        return True
    
    print(f"❌ Modèle non trouvé: {model_path}")
    print("\n📥 Pour télécharger le modèle:")
    print("1. Créez le dossier 'models': mkdir models")
    print("2. Téléchargez depuis: https://huggingface.co/TheBloke/Mistral-7B-Instruct-v0.2-GGUF")
    print("3. Placez le fichier .gguf dans le dossier 'models'")
    print("4. Ou définissez MISTRAL_MODEL_PATH avec le chemin complet")
    
    return False

def create_models_dir():
    """Crée le dossier models s'il n'existe pas"""
    models_dir = Path("models")
    if not models_dir.exists():
        models_dir.mkdir()
        print("📁 Dossier 'models' créé")

def main():
    """Fonction principale"""
    print("🚀 Démarrage de l'API Mistral 7B")
    print("=" * 50)
    
    # Vérifications
    if not check_python_version():
        sys.exit(1)
    
    check_dependencies()
    create_models_dir()
    
    if not check_model():
        print("\n⚠️  L'API peut démarrer sans modèle pour les tests")
        response = input("Continuer sans modèle? (y/N): ")
        if response.lower() != 'y':
            sys.exit(1)
    
    print("\n🌐 Démarrage de l'API...")
    print("📡 L'API sera disponible sur: http://localhost:8001")
    print("📖 Documentation: http://localhost:8001/docs")
    print("🔍 Health check: http://localhost:8001/health")
    print("\n⏹️  Pour arrêter: Ctrl+C")
    print("=" * 50)
    
    # Démarrage de l'API
    try:
        subprocess.run([sys.executable, "main.py"])
    except KeyboardInterrupt:
        print("\n👋 Arrêt de l'API")

if __name__ == "__main__":
    main() 