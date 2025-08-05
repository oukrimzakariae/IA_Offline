<?php

namespace App\Http\Controllers;

use App\Models\ProductionHoraire;
use App\Services\AiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AiController extends Controller
{
    private $aiService;
    
    public function __construct(AiService $aiService)
    {
        $this->aiService = $aiService;
    }
    
    /**
     * Affiche la page principale
     */
    public function index()
    {
        return view('ai.index');
    }
    
    /**
     * Traite la question de l'utilisateur
     */
    public function ask(Request $request)
    {
        $request->validate([
            'question' => 'required|string|max:500'
        ]);
        
        $question = $request->input('question');
        
        try {
            $response = $this->aiService->generateResponse($question);
            $sqlQuery = $this->aiService->getLastSqlQuery();
            return response()->json([
                'success' => true,
                'response' => $response,
                'sql_query' => $sqlQuery
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors du traitement de la question', [
                'question' => $question,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors du traitement de votre question.'
            ]);
        }
    }
    
    /**
     * Affiche les statistiques de la base de données
     */
    public function stats()
    {
        try {
            $stats = [
                'total_records' => ProductionHoraire::count(),
                'unique_units' => ProductionHoraire::distinct('unite_prod')->count('unite_prod'),
                'date_range' => [
                    'min' => ProductionHoraire::min('date_prod'),
                    'max' => ProductionHoraire::max('date_prod')
                ],
                'sample_units' => ProductionHoraire::distinct('unite_prod')
                    ->limit(5)
                    ->pluck('unite_prod')
                    ->toArray()
            ];
            
            return response()->json([
                'success' => true,
                'stats' => $stats
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des statistiques'
            ]);
        }
    }
}
