# 🚀 IA offline v1.0 – Analyse intelligente des données de production

Application Laravel + Python (Mistral 7B) pour analyser et interroger une base de production en local, sans dépendance cloud.

---

## ⚡ Vue d'ensemble du fonctionnement

1. **Saisie de la question** (interface web Blade)
2. **Envoi à Laravel** (`/ai/ask`)
3. **Appel à l'API Python** (mistral_api/main.py, modèle LLM local)
4. **Génération d'une requête SQL** (par le LLM)
5. **Correction automatique pour SQLite** (MONTH()/YEAR() → strftime)
6. **Exécution SQL sur la base SQLite** (via Laravel)
7. **Reformulation de la réponse** (optionnel, par l'IA)
8. **Affichage de la réponse et de la requête SQL**

---

## 🛠️ Technologies principales
- **Backend** : Laravel 10+ (PHP)
- **Base de données** : SQLite (par défaut) - Compatible MySQL/PostgreSQL
- **IA** : Mistral 7B (GGUF, via llama-cpp-python)
- **API Python** : FastAPI
- **Frontend** : Blade, Bootstrap 5, jQuery

---

## 📦 Prérequis
- PHP 8.2+
- Composer
- Python 3.8+
- pip
- 8GB RAM minimum (pour Mistral 7B)

---

## 🔧 Outils et versions exactes

### Backend Laravel
- **PHP** : 8.2+ (recommandé 8.3)
- **Laravel** : 10.x
- **Composer** : 2.x
- **SQLite** : 3.x (inclus avec PHP)

### Frontend
- **Bootstrap** : 5.3.x
- **jQuery** : 3.7.x
- **Blade** : (inclus avec Laravel)

### API Python
- **Python** : 3.8+ (recommandé 3.11)
- **FastAPI** : 0.104.x
- **uvicorn** : 0.24.x
- **llama-cpp-python** : 0.2.x
- **pydantic** : 2.x

### Modèle IA
- **Mistral 7B Instruct** : GGUF format
- **Version recommandée** : mistral-7b-instruct-v0.2.Q4_K_M.gguf
- **Taille** : ~4GB (quantifié Q4)

### Dépendances principales
```bash
# PHP (composer.json)
"php": "^8.2",
"laravel/framework": "^10.0",

# Python (requirements.txt)
fastapi==0.104.1
uvicorn==0.24.0
llama-cpp-python==0.2.11
pydantic==2.5.0
```

---

## 🚀 Installation rapide

### 1. Installer les dépendances Laravel
```bash
composer install
cp .env.example .env
php artisan key:generate
```

### 2. Configurer la base SQLite
Dans `.env` :
```
DB_CONNECTION=sqlite
DB_DATABASE=/chemin/vers/Projet/database/database.sqlite
MISTRAL_API_URL=http://localhost:8001
MISTRAL_TIMEOUT=30
```
Créer le fichier :
```bash
touch database/database.sqlite
```

### 3. Migrer et peupler la base
```bash
php artisan migrate
php artisan db:seed --class=ProductionHoraireSeeder
```

### 4. Installer et lancer l'API Python
```bash
cd mistral_api
pip install -r requirements.txt
python main.py
```
Le modèle doit être dans `mistral_api/models/` (ex : `mistral-7b-instruct-v0.2.Q4_K_M.gguf`).

### 5. Lancer Laravel
```bash
php artisan serve
```

---

## 🖥️ Structure du projet
```
Projet/
├── app/
│   ├── Http/Controllers/
│   │   ├── AiController.php         # Contrôleur principal IA
│   │   └── Controller.php          # Contrôleur de base Laravel
│   ├── Models/
│   │   ├── ProductionHoraire.php   # Modèle de données production
│   │   └── User.php                # Modèle utilisateur
│   └── Services/
│       └── AiService.php           # Service IA (génération, validation, exécution SQL)
├── config/
│   └── ai.php                      # Config IA
├── database/
│   ├── migrations/                 # Migrations (users, cache, jobs, production horaires)
│   └── seeders/
│       ├── ProductionHoraireSeeder.php
│       └── DatabaseSeeder.php
├── mistral_api/
│   ├── main.py                     # API Python (LLM, SQL, reformulation)
│   ├── requirements.txt            # Dépendances Python
│   └── models/                     # Modèle GGUF
├── resources/views/ai/index.blade.php # Interface utilisateur
├── routes/
│   ├── web.php                     # Routes web principales
│   ├── api.php                     # Routes API
│   └── console.php                 # Routes console
└── .env, README.md, etc.
```

---

## 🧪 Exemples de questions
- "Quelle est la production de SAFI_TR1 le 24 février à 15H ?"
- "Combien d'unités dans la base ?"
- "Quelle unité a eu la plus haute production le 2 juillet 2024 ?"
- "Quelle est la production maximale en février 2023 ?"

---

## 🛠️ Dépannage

### Erreurs courantes

**1. "no such function: MONTH" (SQLite)**
- ✅ **Résolu** : Correction automatique MONTH()/YEAR() → strftime() dans le code
- Si l'erreur persiste, vérifiez que l'API Python est redémarrée

**2. "Unauthenticated"**
- ✅ **Résolu** : Middleware d'authentification temporairement désactivé pour les tests
- Pour la production, remettez `auth` dans `routes/web.php` et `auth:sanctum` dans `routes/api.php`

**3. API Python ne répond pas**
- Vérifier que `python main.py` tourne bien sur le port 8001
- Vérifier les logs dans le terminal Python

**4. Modèle non trouvé**
- Vérifier le chemin dans `mistral_api/models/`
- Télécharger le modèle GGUF si nécessaire

**5. Erreur SQL**
- Vérifier la validité de la requête générée (voir logs Laravel)
- Vérifier que la table `app_dn_production_horaire` existe

### Logs utiles
- **Laravel** : `storage/logs/laravel.log`
- **Python** : Terminal où tourne `main.py`

---

## 🔒 Sécurité

### Configuration actuelle (développement)
- ✅ Validation stricte des requêtes SQL générées (seul SELECT autorisé)
- ✅ Filtrage des mots-clés dangereux
- ⚠️ **Authentification désactivée** pour les tests

### Pour la production
Remettez l'authentification dans les routes :

**routes/web.php :**
```php
Route::prefix('ai')->middleware(['auth', 'throttle:10,1'])->group(function () {
    Route::get('/stats', [AiController::class, 'stats'])->name('ai.stats');
    Route::post('/ask', [AiController::class, 'ask']);
});
```

**routes/api.php :**
```php
Route::middleware(['auth:sanctum', 'throttle:10,1'])->group(function () {
    Route::post('/ai/ask', [AiController::class, 'ask']);
    Route::post('/generate-sql', [AiController::class, 'generateSql']);
});
```

---

## 🔧 Corrections apportées

### Compatibilité SQLite
- **Problème** : Les requêtes SQL générées utilisaient MONTH() et YEAR() (MySQL) sur SQLite
- **Solution** : Correction automatique côté Laravel et Python
- **Fichiers modifiés** : `app/Services/AiService.php`, `mistral_api/main.py`

### Authentification
- **Problème** : Routes protégées par authentification
- **Solution** : Désactivation temporaire pour les tests
- **Fichiers modifiés** : `routes/web.php`, `routes/api.php`

---

## 📄 Licence
MIT
