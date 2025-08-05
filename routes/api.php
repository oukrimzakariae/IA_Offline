<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AiController;

Route::middleware(['throttle:10,1'])->group(function () {
Route::post('/ai/ask', [AiController::class, 'ask']);
Route::post('/generate-sql', [AiController::class, 'generateSql']);
});