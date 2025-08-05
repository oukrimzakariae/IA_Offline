#!/usr/bin/env python3
"""
API FastAPI pour servir le modèle Mistral 7B
Génère des requêtes SQL à partir de questions en français
"""

import os
import json
import logging
from typing import Dict, List, Optional
from pathlib import Path

from fastapi import FastAPI, HTTPException, Body
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import JSONResponse
from pydantic import BaseModel
import uvicorn

# Configuration du logging
logging.basicConfig(level=logging.INFO)
logger = logging.getLogger(__name__)

# Import de llama-cpp-python
try:
    from llama_cpp import Llama
except ImportError:
    logger.error("llama-cpp-python non installé. Installez-le avec: pip install llama-cpp-python")
    Llama = None

app = FastAPI(
    title="Mistral 7B SQL Generator API",
    description="API pour générer des requêtes SQL avec Mistral 7B",
    version="1.0.0"
)

# Configuration CORS pour Laravel
app.add_middleware(
    CORSMiddleware,
    allow_origins=["http://localhost:8000", "http://127.0.0.1:8000"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# Modèle global
llm = None

class QuestionRequest(BaseModel):
    question: str
    table_name: str
    columns: Dict[str, str]

class SQLResponse(BaseModel):
    sql_query: str
    explanation: Optional[str] = None

def load_model():
    """Charge le modèle Mistral 7B"""
    global llm
    
    # Chemin vers le modèle GGUF
    model_path = os.getenv("MISTRAL_MODEL_PATH", "models/mistral-7b-instruct-v0.2.Q4_K_M.gguf")
    
    if not os.path.exists(model_path):
        logger.error(f"Modèle non trouvé: {model_path}")
        logger.info("Téléchargez le modèle depuis: https://huggingface.co/TheBloke/Mistral-7B-Instruct-v0.2-GGUF")
        return False
    
    try:
        logger.info(f"Chargement du modèle: {model_path}")
        if Llama is None:
            raise ImportError("llama-cpp-python n'est pas installé. Installez-le avec: pip install llama-cpp-python")
        # Détection automatique du GPU (CUDA)
        try:
            import torch
            cuda_available = torch.cuda.is_available()
        except ImportError:
            cuda_available = False
        n_gpu_layers = -1 if cuda_available else 0  # -1 = tout sur GPU, 0 = CPU uniquement
        if cuda_available:
            logger.info("GPU CUDA détecté : le modèle utilisera le GPU (RTX 3060)")
            logger.info(f"Nom du GPU détecté par torch : {torch.cuda.get_device_name(0)}")
        else:
            logger.info("Aucun GPU CUDA détecté : le modèle utilisera le CPU")
        llm = Llama(
            model_path=model_path,
            n_ctx=2048,
            n_threads=4,
            n_gpu_layers=n_gpu_layers
        )
        logger.info("Modèle chargé avec succès!")
        return True
    except Exception as e:
        logger.error(f"Erreur lors du chargement du modèle: {e}")
        return False

def generate_sql_prompt(question: str, table_name: str, columns: Dict[str, str]) -> str:
    """Génère le prompt pour la génération SQL"""
    
    columns_desc = "\n".join([f"- {col}: {desc}" for col, desc in columns.items()])
    
    prompt = f"""Tu es un expert SQL. Génère une requête SQL SELECT adaptée à la question de l'utilisateur.

Table: {table_name}
Colonnes disponibles:
{columns_desc}

Question: {question}

Instructions:
1. Génère UNIQUEMENT une requête SQL SELECT, sans commentaire ni explication.
2. Utilise la table {table_name} et les colonnes listées.
3. Utilise toutes les fonctions SQL nécessaires (AVG, SUM, COUNT, MAX, MIN, GROUP BY, ORDER BY, etc.) selon la question.
4. Si la question demande une comparaison, un classement ou un filtrage, adapte la requête en conséquence.
5. Assure-toi que la requête est sécurisée (pas d'injection SQL).
6. Si la question n'est pas réalisable en SQL, retourne une requête vide.
7. **Génère TOUJOURS une requête SQL qui commence par SELECT, même pour les moyennes, totaux, comparaisons, etc.**

Requête SQL:"""

    return prompt

@app.on_event("startup")
async def startup_event():
    """Événement de démarrage - charge le modèle"""
    if Llama is None:
        logger.error("llama-cpp-python non disponible")
        return
    
    if not load_model():
        logger.error("Impossible de charger le modèle Mistral")

@app.get("/")
async def root():
    """Point d'entrée principal"""
    return {
        "message": "Mistral 7B SQL Generator API",
        "status": "running",
        "model_loaded": llm is not None
    }

@app.get("/health")
async def health_check():
    """Vérification de santé de l'API"""
    return {
        "status": "healthy",
        "model_loaded": llm is not None
    }

@app.post("/generate-sql", response_model=SQLResponse)
async def generate_sql(request: QuestionRequest):
    """Génère une requête SQL à partir d'une question"""
    
    if llm is None:
        raise HTTPException(
            status_code=503, 
            detail="Modèle Mistral non chargé. Vérifiez que le fichier GGUF est présent."
        )
    
    try:
        # Générer le prompt
        prompt = generate_sql_prompt(
            request.question, 
            request.table_name, 
            request.columns
        )
        
        logger.info(f"Génération SQL pour: {request.question}")
        
        # Générer la réponse avec le modèle
        response = llm(
            prompt,
            max_tokens=512,
            temperature=0.1,
            stop=["\n\n", "Question:", "Instructions:"]
        )
        
        # Extraire la requête SQL
        if isinstance(response, dict) and 'choices' in response:
            sql_query = response['choices'][0]['text'].strip()
        else:
            # Si c'est un itérateur, on récupère le premier élément
            first = next(response)
            sql_query = first['choices'][0]['text'].strip()
        
        # Nettoyer la réponse
        if sql_query.startswith("SELECT"):
            # Supprimer les lignes vides et les commentaires
            lines = sql_query.split('\n')
            clean_lines = []
            for line in lines:
                line = line.strip()
                if line and not line.startswith('--') and not line.startswith('/*'):
                    clean_lines.append(line)
            sql_query = ' '.join(clean_lines)

        # Correction automatique pour SQLite : remplacer MONTH() et YEAR() par strftime
        # (On suppose que la cible est SQLite si le projet Laravel l'utilise)
        import re
        sql_query = re.sub(r"MONTH\s*\(([^)]+)\)", r"strftime('%m', \1)", sql_query, flags=re.IGNORECASE)
        sql_query = re.sub(r"YEAR\s*\(([^)]+)\)", r"strftime('%Y', \1)", sql_query, flags=re.IGNORECASE)

        logger.info(f"Requête SQL générée (corrigée): {sql_query}")
        
        return SQLResponse(
            sql_query=sql_query,
            explanation=f"Requête générée pour: {request.question}"
        )
        
    except Exception as e:
        logger.error(f"Erreur lors de la génération SQL: {e}")
        raise HTTPException(
            status_code=500,
            detail=f"Erreur lors de la génération SQL: {str(e)}"
        )

@app.get("/model-info")
async def model_info():
    """Informations sur le modèle chargé"""
    if llm is None:
        return {"model_loaded": False}
    
    return {
        "model_loaded": True,
        "model_type": "Mistral 7B Instruct",
        "context_length": llm.n_ctx,
        "threads": llm.n_threads
    }

def generate_natural_language_response(question: str, sql_query: str, sql_result: str) -> str:
    prompt = f"""Tu es un assistant expert en analyse de données.
Voici la question de l'utilisateur : {question}
Voici la requête SQL générée : {sql_query}
Voici le résultat SQL : {sql_result}

Formule TOUJOURS une réponse claire, concise et naturelle pour l'utilisateur, en une ou deux phrases maximum, même si la donnée est absente ou la requête SQL vide.
- Si la question est vague, propose une interprétation ou demande une précision.
- Si le résultat est partiel ou vide, explique-le gentiment et propose des alternatives (par exemple, suggère d'autres dates ou unités proches, ou invite à reformuler la question).
- Si la question est comparative ou statistique, explique le résultat de façon pédagogique.
- Utilise un ton professionnel, bienveillant et accessible.
- Ne répète jamais la requête SQL dans la réponse.

Réponse :"""
    if llm is None:
        return "Le modèle n'est pas chargé."
    response = llm(
        prompt,
        max_tokens=256,
        temperature=0.2,
        stop=["\n\n", "Question:", "Réponse:"]
    )
    if isinstance(response, dict) and 'choices' in response:
        return response['choices'][0]['text'].strip()
    else:
        first = next(response)
        return first['choices'][0]['text'].strip()

@app.post("/generate-nl-response")
async def generate_nl_response(
    question: str = Body(...),
    sql_query: str = Body(...),
    sql_result: str = Body(...)
):
    try:
        nl_response = generate_natural_language_response(question, sql_query, sql_result)
        return JSONResponse(content={"response": nl_response})
    except Exception as e:
        return JSONResponse(content={"error": str(e)}, status_code=500)

if __name__ == "__main__":
    # Configuration du serveur
    host = os.getenv("HOST", "127.0.0.1")
    port = int(os.getenv("PORT", "8001"))
    
    logger.info(f"Démarrage du serveur sur {host}:{port}")
    
    uvicorn.run(
        "main:app",
        host=host,
        port=port,
        reload=False,
        log_level="info"
    ) 