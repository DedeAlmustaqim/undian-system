<?php

use App\Http\Controllers\DrawingController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\ParticipantController;
use App\Http\Controllers\PrizeCategoryController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Events
Route::apiResource('events', EventController::class);

// Participants (nested under events)
Route::prefix('events/{event}')->group(function () {
    Route::get('participants', [ParticipantController::class, 'index']);
    Route::post('participants', [ParticipantController:: class, 'store']);
    Route::get('participants/eligible', [ParticipantController::class, 'eligible']);
    Route::get('participants/{participant}', [ParticipantController::class, 'show']);
    Route::put('participants/{participant}', [ParticipantController::class, 'update']);
    Route::delete('participants/{participant}', [ParticipantController::class, 'destroy']);
});

// Prize Categories (nested under events)
Route::prefix('events/{event}')->group(function () {
    Route:: get('categories', [PrizeCategoryController::class, 'index']);
    Route::post('categories', [PrizeCategoryController::class, 'store']);
    Route::get('categories/{category}', [PrizeCategoryController:: class, 'show']);
    Route::put('categories/{category}', [PrizeCategoryController::class, 'update']);
    Route::delete('categories/{category}', [PrizeCategoryController::class, 'destroy']);
});

// Drawing (nested under events/categories)
Route::prefix('events/{event}/categories/{category}')->group(function () {
    Route::get('eligible', [DrawingController:: class, 'getEligible']);
    Route::post('roll', [DrawingController::class, 'roll']);
    Route::post('select-winners', [DrawingController::class, 'selectWinners']);
    Route::post('winners/{winner}/reroll', [DrawingController::class, 'reroll']);
    Route::post('reset', [DrawingController::class, 'reset']);
});

// Import
Route::post('events/{event}/import/participants', [ImportController::class, 'importParticipants']);
Route::get('import/template', [ImportController:: class, 'downloadTemplate']);

// History
Route::get('events/{event}/history', [HistoryController::class, 'index']);
Route::get('events/{event}/winners', [HistoryController::class, 'winners']);

// Health check
Route::get('health', function () {
    return response()->json(['status' => 'ok', 'timestamp' => now()]);
});