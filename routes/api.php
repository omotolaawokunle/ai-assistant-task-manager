<?php

use App\Http\Controllers\ChatController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\TaskController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::post('/chat', [ChatController::class, 'store']);
    
    Route::apiResource('tasks', TaskController::class)->except(['store']);
    Route::apiResource('projects', ProjectController::class)->only(['index']);
    Route::apiResource('tags', TagController::class)->only(['index']);
    Route::apiResource('reports', ReportController::class)->only(['index', 'show', 'store']);
});
