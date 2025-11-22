<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\GoalController;

Route::get('/test', function () {
    return response()->json(['message' => 'API route working']);
});

Route::get('/journals', [JournalController::class, 'index']);
Route::post('/journals', [JournalController::class, 'store']);
Route::get('/journals/{id}', [JournalController::class, 'show']);
Route::put('/journals/{id}', [JournalController::class, 'update']);
Route::delete('/journals/{id}', [JournalController::class, 'destroy']);



Route::get('/notes', [NoteController::class, 'index']);
Route::post('/notes', [NoteController::class, 'store']);
Route::get('/notes/{id}', [NoteController::class, 'show']);
Route::put('/notes/{id}', [NoteController::class, 'update']);
Route::delete('/notes/{id}', [NoteController::class, 'destroy']);

Route::get('/goals', [GoalController::class, 'index']); 
Route::post('/goals', [GoalController::class, 'store']); 
Route::get('/goals/{goal}', [GoalController::class, 'show']); 
Route::put('/goals/{goal}', [GoalController::class, 'update']); 
Route::delete('/goals/{goal}', [GoalController::class, 'destroy']); 

Route::post('/goals/{goal}/progress', [GoalController::class, 'updateProgress']); 

Route::get('/goals-upcoming-deadlines', [GoalController::class, 'upcomingDeadlines']); 
Route::get('/goals-by-category/{category}', [GoalController::class, 'byCategory']);
Route::get('/goals-statistics', [GoalController::class, 'statistics']);