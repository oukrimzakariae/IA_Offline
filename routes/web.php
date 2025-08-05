<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AiController;

// Route principale vers l'interface AI
Route::get('/', [AiController::class, 'index'])->name('ai.index');

// Routes API pour l'IA
Route::prefix('ai')->middleware(['throttle:10,1'])->group(function () {
    Route::get('/stats', [AiController::class, 'stats'])->name('ai.stats');
    Route::post('/ask', [AiController::class, 'ask']);
});
