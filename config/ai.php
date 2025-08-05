<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Configuration de l'IA Mistral 7B
    |--------------------------------------------------------------------------
    |
    | Paramètres pour l'API locale de Mistral 7B
    |
    */
    
    'mistral_api_url' => env('MISTRAL_API_URL', 'http://localhost:8001'),
    
    'mistral_timeout' => env('MISTRAL_TIMEOUT', 30),
    
    /*
    |--------------------------------------------------------------------------
    | Configuration de la base de données
    |--------------------------------------------------------------------------
    |
    | Paramètres pour la base de données de production
    |
    */
    
    'database' => [
        'table_name' => 'app_dn_production_horaire',
        'columns' => [
            'unite_prod' => 'string - unité de production (ex: SAFI_TR1)',
            'date_prod' => 'date - date de production (format: YYYY-MM-DD)',
            'heure_prod' => 'string - heure de production (ex: 15H)',
            'prod_value' => 'decimal - valeur de production'
        ]
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Sécurité SQL
    |--------------------------------------------------------------------------
    |
    | Mots-clés interdits dans les requêtes SQL générées
    |
    */
    
    'forbidden_sql_keywords' => [
        'DROP', 'DELETE', 'UPDATE', 'INSERT', 'CREATE', 'ALTER', 'TRUNCATE',
        'EXEC', 'EXECUTE', 'xp_', 'sp_', '--', '/*', '*/', 'UNION', 'INFORMATION_SCHEMA'
    ],
]; 