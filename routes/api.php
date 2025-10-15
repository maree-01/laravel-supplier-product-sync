<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductSyncController;
use App\Http\Controllers\Api\TaskController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Public Product Sync routes (for demo/testing)
Route::prefix('product-sync')->group(function () {
    Route::post('/api', [ProductSyncController::class, 'syncFromApi']);
    Route::post('/csv', [ProductSyncController::class, 'syncFromCsv']);
    Route::get('/status/{syncId}', [ProductSyncController::class, 'getSyncStatus']);
    Route::get('/history', [ProductSyncController::class, 'getSyncHistory']);
    Route::get('/stats', [ProductSyncController::class, 'getSyncStats']);
});

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth routes
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    
    // Task routes
    Route::apiResource('tasks', TaskController::class);
    Route::get('/tasks-due-soon', [TaskController::class, 'dueSoon']);
    Route::get('/task-statistics', [TaskController::class, 'statistics']);
});

Route::get('/health', function () {
    return response()->json(['status' => 'OK', 'timestamp' => now()]);
});
