<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ProductionHoraire extends Model
{
    protected $table = 'app_dn_production_horaire';
    
    protected $fillable = [
        'unite_prod',
        'date_prod',
        'heure_prod',
        'prod_value'
    ];
    
    protected $casts = [
        'date_prod' => 'date',
        'prod_value' => 'decimal:2'
    ];
    
    /**
     * Scope pour filtrer par unité de production
     */
    public function scopeByUnite($query, $unite)
    {
        return $query->where('unite_prod', $unite);
    }
    
    /**
     * Scope pour filtrer par date
     */
    public function scopeByDate($query, $date)
    {
        return $query->where('date_prod', $date);
    }
    
    /**
     * Scope pour filtrer par heure
     */
    public function scopeByHeure($query, $heure)
    {
        return $query->where('heure_prod', $heure);
    }

    /**
     * Production totale par unité
     */
    public static function productionTotaleParUnite()
    {
        return self::select('unite_prod', DB::raw('SUM(prod_value) as total_production'))
            ->groupBy('unite_prod')
            ->orderByDesc('total_production')
            ->get();
    }

    /**
     * Unité la plus productive
     */
    public static function uniteLaPlusProductive()
    {
        return self::select('unite_prod', DB::raw('SUM(prod_value) as total_production'))
            ->groupBy('unite_prod')
            ->orderByDesc('total_production')
            ->first();
    }

    /**
     * Valeurs nulles ou faibles (prod_value <= 5)
     */
    public static function valeursNullesOuFaibles($seuil = 5)
    {
        return self::whereNull('prod_value')
            ->orWhere('prod_value', '<=', $seuil)
            ->orderBy('date_prod')
            ->orderBy('heure_prod')
            ->get();
    }

    /**
     * Moyenne horaire par unité
     */
    public static function moyenneHoraireParUnite($unite = null)
    {
        $query = self::select('unite_prod', 'heure_prod', DB::raw('AVG(prod_value) as moyenne'))
            ->groupBy('unite_prod', 'heure_prod');
        if ($unite) {
            $query->where('unite_prod', $unite);
        }
        return $query->get();
    }

    /**
     * Moyenne journalière par unité
     */
    public static function moyenneJournaliereParUnite($unite = null)
    {
        $query = self::select('unite_prod', 'date_prod', DB::raw('AVG(prod_value) as moyenne'))
            ->groupBy('unite_prod', 'date_prod');
        if ($unite) {
            $query->where('unite_prod', $unite);
        }
        return $query->get();
    }

    /**
     * Détection d'anomalies (prod_value < 0 ou > 250)
     */
    public static function detecterAnomalies($seuil_haut = 250, $seuil_bas = 0)
    {
        return self::where('prod_value', '<', $seuil_bas)
            ->orWhere('prod_value', '>', $seuil_haut)
            ->orderBy('date_prod')
            ->orderBy('heure_prod')
            ->get();
    }

    /**
     * Classement des unités par performance moyenne
     */
    public static function classementParPerformanceMoyenne()
    {
        return self::select('unite_prod', DB::raw('AVG(prod_value) as moyenne_production'))
            ->groupBy('unite_prod')
            ->orderByDesc('moyenne_production')
            ->get();
    }

    /**
     * Jours sans production (aucune unité n'a produit)
     */
    public static function joursSansProduction()
    {
        $dates = self::select('date_prod')
            ->groupBy('date_prod')
            ->havingRaw('SUM(prod_value) = 0')
            ->pluck('date_prod');
        return $dates;
    }

    /**
     * Pics de valeur enregistrés (prod_value > 250)
     */
    public static function picsDeValeur($seuil = 250)
    {
        return self::where('prod_value', '>', $seuil)
            ->orderByDesc('prod_value')
            ->get();
    }

    /**
     * Unité avec la plus haute production à une date donnée
     */
    public static function unitePlusHauteProductionLe($date)
    {
        return self::select('unite_prod', DB::raw('SUM(prod_value) as total_production'))
            ->where('date_prod', $date)
            ->groupBy('unite_prod')
            ->orderByDesc('total_production')
            ->first();
    }

    /**
     * Unités n’ayant rien produit à une date donnée
     */
    public static function unitesSansProductionLe($date)
    {
        $toutes = self::distinct('unite_prod')->pluck('unite_prod');
        $prod = self::where('date_prod', $date)
            ->where('prod_value', '>', 0)
            ->distinct('unite_prod')
            ->pluck('unite_prod');
        return $toutes->diff($prod)->values();
    }

    /**
     * Production d'une unité à une date et heure données
     */
    public static function productionUniteDateHeure($unite, $date, $heure)
    {
        return self::where('unite_prod', $unite)
            ->where('date_prod', $date)
            ->where('heure_prod', $heure)
            ->first();
    }

    /**
     * Production moyenne horaire d'une unité à une date donnée
     */
    public static function moyenneHoraireUniteDate($unite, $date)
    {
        return self::where('unite_prod', $unite)
            ->where('date_prod', $date)
            ->select('heure_prod', DB::raw('AVG(prod_value) as moyenne'))
            ->groupBy('heure_prod')
            ->orderBy('heure_prod')
            ->get();
    }
}
