<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class AiService
{
    private $apiUrl;
    private $lastSqlQuery = null;
    
    public function __construct()
    {
        // URL de l'API Python locale qui gère Mistral 7B
        $this->apiUrl = config('ai.mistral_api_url', 'http://localhost:8001');
    }
    
    /**
     * Envoie une question à l'IA et récupère la requête SQL générée
     */
    public function generateSqlQuery(string $question): ?string
    {
        try {
            $response = Http::timeout(30)->post($this->apiUrl . '/generate-sql', [
                'question' => $question,
                'table_name' => 'app_dn_production_horaire ',
                'columns' => [
                    'unite_prod' => 'string - unité de production (ex: SAFI_TR1)',
                    'date_prod' => 'date - date de production (format: YYYY-MM-DD)',
                    'heure_prod' => 'string - heure de production (ex: 15H)',
                    'prod_value' => 'decimal - valeur de production'
                ]
            ]);
            
            if ($response->successful()) {
                $data = $response->json();
                return $data['sql_query'] ?? null;
            }
            
            Log::error('Erreur API Mistral', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
            
            return null;
            
        } catch (\Exception $e) {
            Log::error('Exception lors de la génération SQL', [
                'message' => $e->getMessage(),
                'question' => $question
            ]);
            
            return null;
        }
    }
    
    /**
     * Valide et sécurise une requête SQL
     */
    public function cleanSqlQuery(string $sql): string
    {
        $sql = trim($sql);
        if (str_starts_with($sql, '```sql')) {
            $sql = substr($sql, 5);
        }
        $sql = trim($sql);
        if (str_starts_with($sql, '```')) {
            $sql = substr($sql, 3);
        }
        $sql = trim($sql);
        if (str_ends_with($sql, '```')) {
            $sql = substr($sql, 0, -3);
        }
        $sql = trim($sql);
        // Supprimer tout caractère non imprimable, séparateur, ou point-virgule en début de requête
        $sql = preg_replace('/^[^a-zA-Z0-9]*SELECT/i', 'SELECT', $sql);
        $sql = trim($sql);
        // Extraire à partir du premier SELECT (insensible à la casse)
        $pos = stripos($sql, 'SELECT');
        if ($pos !== false) {
            $sql = substr($sql, $pos);
        }
        $sql = trim($sql);
        return $sql;
    }

    public function validateSqlQuery(string $sql): bool|string
    {
        $sql = $this->cleanSqlQuery($sql);
        // Vérifications de sécurité basiques
        $forbiddenKeywords = [
            'DROP', 'DELETE', 'UPDATE', 'INSERT', 'CREATE', 'ALTER', 'TRUNCATE',
            'EXEC', 'EXECUTE', 'xp_', 'sp_', '--', '/*', '*/', 'UNION', 'INFORMATION_SCHEMA'
        ];
        $sqlUpper = strtoupper($sql);
        foreach ($forbiddenKeywords as $keyword) {
            if (str_contains($sqlUpper, $keyword)) {
                return "Mot-clé interdit détecté : $keyword";
            }
        }
        if (!preg_match('/^SELECT/i', $sql)) {
            return "La requête ne commence pas par SELECT (après extraction). Requête nettoyée : $sql";
        }
        if (!str_contains(strtolower($sql), 'app_dn_production_horaire')) {
            return "La table app_dn_production_horaire n'est pas trouvée dans la requête";
        }
        return true;
    }
    
    /**
     * Formate la réponse pour l'affichage
     */
    public function formatResponse($data, string $originalQuestion): string
    {
        if (empty($data)) {
            return "Aucune donnée trouvée pour votre question : \"{$originalQuestion}\"";
        }
        
        $response = "Résultat pour : \"{$originalQuestion}\"\n\n";
        
        if (is_array($data) && count($data) > 0) {
            $response .= "📊 Données trouvées :\n";
            
            foreach ($data as $index => $row) {
                $response .= "\n" . ($index + 1) . ". ";
                
                if (isset($row->unite_prod)) {
                    $response .= "Unité : {$row->unite_prod} | ";
                }
                if (isset($row->date_prod)) {
                    $response .= "Date : {$row->date_prod} | ";
                }
                if (isset($row->heure_prod)) {
                    $response .= "Heure : {$row->heure_prod} | ";
                }
                if (isset($row->prod_value)) {
                    $response .= "Production : {$row->prod_value}";
                }
            }
            
            if (count($data) === 1) {
                $row = $data[0];
                $response .= "\n\n💡 Résumé : La production de ";
                if (isset($row->unite_prod)) {
                    $response .= "l'unité {$row->unite_prod} ";
                }
                if (isset($row->date_prod) && isset($row->heure_prod)) {
                    $response .= "le {$row->date_prod} à {$row->heure_prod} ";
                }
                if (isset($row->prod_value)) {
                    $response .= "est de {$row->prod_value}.";
                }
            } else {
                $response .= "\n\n📈 Total : " . count($data) . " enregistrements trouvés.";
            }
        }
        
        return $response;
    }

    /**
     * Répond directement aux questions analytiques courantes sans passer par l'API NLP
     */
    public function repondreQuestionAnalytique(string $question)
    {
        $q = mb_strtolower($question);
        // Production totale par unité
        if (str_contains($q, 'production totale') && str_contains($q, 'unité')) {
            $data = \App\Models\ProductionHoraire::productionTotaleParUnite();
            return $this->formatResponse($data, $question);
        }
        // Unité la plus productive
        if ((str_contains($q, 'unité la plus productive') || str_contains($q, 'meilleure unité'))) {
            $data = \App\Models\ProductionHoraire::uniteLaPlusProductive();
            return $this->formatResponse([$data], $question);
        }
        // Valeurs nulles ou faibles
        if (str_contains($q, 'valeurs nulles') || str_contains($q, 'valeurs faibles')) {
            $data = \App\Models\ProductionHoraire::valeursNullesOuFaibles();
            return $this->formatResponse($data, $question);
        }
        // Moyenne horaire
        if (str_contains($q, 'moyenne horaire')) {
            $data = \App\Models\ProductionHoraire::moyenneHoraireParUnite();
            return $this->formatResponse($data, $question);
        }
        // Moyenne journalière
        if (str_contains($q, 'moyenne journalière') || str_contains($q, 'moyenne quotidienne')) {
            $data = \App\Models\ProductionHoraire::moyenneJournaliereParUnite();
            return $this->formatResponse($data, $question);
        }
        // Anomalies
        if (str_contains($q, 'anomalie')) {
            $data = \App\Models\ProductionHoraire::detecterAnomalies();
            return $this->formatResponse($data, $question);
        }
        // Classement des entités
        if (str_contains($q, 'classe') && str_contains($q, 'performance')) {
            $data = \App\Models\ProductionHoraire::classementParPerformanceMoyenne();
            return $this->formatResponse($data, $question);
        }
        // Jours sans production
        if (str_contains($q, 'jours sans production')) {
            $data = \App\Models\ProductionHoraire::joursSansProduction();
            return "Jours sans production :\n" . $data->implode(", ");
        }
        // Pics de valeur
        if (str_contains($q, 'pics de valeur') || str_contains($q, 'valeurs élevées')) {
            $data = \App\Models\ProductionHoraire::picsDeValeur();
            return $this->formatResponse($data, $question);
        }
        // Unité la plus productive à une date donnée
        if (preg_match('/unité (?:la )?plus (?:haute|productive).*?(\d{4}-\d{2}-\d{2}|\d{1,2} [a-zéû]+ \d{4})/i', $question, $m)) {
            $date = $this->parseDate($m[1]);
            $data = \App\Models\ProductionHoraire::unitePlusHauteProductionLe($date);
            if ($data) {
                return "Le $date, l'unité {$data->unite_prod} a eu la plus haute production avec {$data->total_production} unités.";
            } else {
                return "Aucune donnée de production trouvée pour la date $date.";
            }
        }
        // Unités n’ayant rien produit à une date donnée
        if (preg_match('/unit[ée]s? n[’\']?ont rien produit.*(\d{4}-\d{2}-\d{2}|\d{1,2} [a-zéû]+ \d{4})/i', $question, $m)) {
            $date = $this->parseDate($m[1]);
            $data = \App\Models\ProductionHoraire::unitesSansProductionLe($date);
            return "Unités sans production le $date :\n" . $data->implode(", ");
        }
        // Production d'une unité à une date et heure données
        if (preg_match('/production de ([\w_]+) (?:le|à) (\d{4}-\d{2}-\d{2}|\d{1,2} [a-zéû]+ \d{4})(?: à (\d{2}H))?/i', $question, $m)) {
            $unite = $m[1];
            $date = $this->parseDate($m[2]);
            $heure = isset($m[3]) ? $m[3] : null;
            if ($heure) {
                $data = \App\Models\ProductionHoraire::productionUniteDateHeure($unite, $date, $heure);
                return $this->formatResponse([$data], $question);
            } else {
                $data = \App\Models\ProductionHoraire::where('unite_prod', $unite)->where('date_prod', $date)->get();
                return $this->formatResponse($data, $question);
            }
        }
        // Production moyenne horaire d'une unité à une date donnée
        if (preg_match('/production moyenne horaire de ([\w_]+) (?:le|à) (\d{4}-\d{2}-\d{2}|\d{1,2} [a-zéû]+ \d{4})/i', $question, $m)) {
            $unite = $m[1];
            $date = $this->parseDate($m[2]);
            $data = \App\Models\ProductionHoraire::moyenneHoraireUniteDate($unite, $date);
            return $this->formatResponse($data, $question);
        }
        return null;
    }

    public function generateResponse(string $question)
    {
        // 0. Tenter de répondre directement si question analytique connue
        $direct = $this->repondreQuestionAnalytique($question);
        if ($direct !== null) {
            return $direct;
        }
        // 1. Générer la requête SQL
        $sqlQuery = $this->generateSqlQuery($question);
        $this->lastSqlQuery = $sqlQuery;
        if ($sqlQuery === null) {
            $this->lastSqlQuery = null;
            return "Erreur lors de la génération de la requête SQL (x_x).";
        }

        // Nettoyage de la requête SQL générée (suppression des balises ```sql et ```)
        $sqlQuery = preg_replace('/^```sql|```$/i', '', trim($sqlQuery));
        $sqlQuery = trim($sqlQuery);

        // Correction automatique pour SQLite : remplacer MONTH() et YEAR() par strftime
        $defaultConnection = config('database.default');
        $isSqlite = config('database.connections.' . $defaultConnection . '.driver') === 'sqlite';
        if ($isSqlite) {
            // Remplacer MONTH(col) par strftime('%m', col)
            $sqlQuery = preg_replace('/MONTH\s*\(([^)]+)\)/i', "strftime('%m', $1)", $sqlQuery);
            // Remplacer YEAR(col) par strftime('%Y', col)
            $sqlQuery = preg_replace('/YEAR\s*\(([^)]+)\)/i', "strftime('%Y', $1)", $sqlQuery);
        }

        // Log de la requête SQL corrigée
        Log::info('SQL corrigée avant exécution', ['sql_query_corrigee' => $sqlQuery]);

        // 2. Valider la requête SQL
        $validationResult = $this->validateSqlQuery($sqlQuery);
        if ($validationResult !== true) {
            $this->lastSqlQuery = null; // Ne pas renvoyer de requête SQL si non valide
            return $validationResult;
        }

        // 3. Exécuter la requête SQL
        $results = null;
        try {
            $results = DB::select($sqlQuery);
        } catch (\Exception $e) {
            Log::error('Exception lors de l\'exécution SQL', [
                'message' => $e->getMessage(),
                'sql_query' => $sqlQuery
            ]);
            $this->lastSqlQuery = null;
            return "Erreur lors de l'exécution de la requête SQL (x_x) .";
        }

        // 4. Extraction intelligente du résultat pour SUM/AVG/etc.
        $sqlResultForNL = $results;
        if (is_array($results) && count($results) === 1 && is_object($results[0])) {
            $row = (array)$results[0];
            if (count($row) === 1) {
                $sqlResultForNL = array_values($row)[0];
            }
        }

        // 5. Générer une réponse naturelle via l'IA
        $nlResponse = null;
        try {
            $nlApiResponse = Http::timeout(30)->post($this->apiUrl . '/generate-nl-response', [
                'question' => $question,
                'sql_query' => $sqlQuery,
                'sql_result' => json_encode($sqlResultForNL)
            ]);
            if ($nlApiResponse->successful()) {
                $nlResponse = $nlApiResponse->json()['response'] ?? null;
            }
        } catch (\Exception $e) {
            // On ignore l'erreur et on garde la réponse formatée classique
        }

        // 6. Formater la réponse classique si besoin
        $formattedResponse = $this->formatResponse($results, $question);
        return $nlResponse ?? $formattedResponse;
    }

    public function getLastSqlQuery()
    {
        return $this->lastSqlQuery;
    }

    /**
     * Parse une date au format YYYY-MM-DD ou "2 juillet 2024" en YYYY-MM-DD
     */
    private function parseDate($dateStr)
    {
        if (preg_match('/\d{4}-\d{2}-\d{2}/', $dateStr)) {
            return $dateStr;
        }
        // Conversion "2 juillet 2024" en "2024-07-02"
        $mois = [
            'janvier' => '01', 'février' => '02', 'mars' => '03', 'avril' => '04',
            'mai' => '05', 'juin' => '06', 'juillet' => '07', 'août' => '08',
            'septembre' => '09', 'octobre' => '10', 'novembre' => '11', 'décembre' => '12'
        ];
        if (preg_match('/(\d{1,2}) ([a-zéû]+) (\d{4})/i', $dateStr, $m)) {
            $jour = str_pad($m[1], 2, '0', STR_PAD_LEFT);
            $moisNum = $mois[mb_strtolower($m[2])];
            $annee = $m[3];
            return "$annee-$moisNum-$jour";
        }
        return $dateStr;
    }
} 