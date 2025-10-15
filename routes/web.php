<?php

use App\Http\Controllers\TaskController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductSyncController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/product-sync');
});

// Comment out Auth routes to avoid the middleware error
// Auth::routes();

// Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

// Remove auth middleware for demo purposes
Route::resource('tasks', TaskController::class);
Route::resource('categories', CategoryController::class);

// Product Sync routes (No authentication required for demo)
Route::prefix('product-sync')->name('product-sync.')->group(function () {
    Route::get('/', [ProductSyncController::class, 'index'])->name('index');
    Route::get('/csv-upload', [ProductSyncController::class, 'csvUpload'])->name('csv-upload');
    Route::post('/csv-upload', [ProductSyncController::class, 'processCsvUpload'])->name('csv-upload.process');
    Route::get('/manual-sync', [ProductSyncController::class, 'manualSync'])->name('manual-sync');
    Route::post('/manual-sync', [ProductSyncController::class, 'processManualSync'])->name('manual-sync.process');
    Route::get('/history', [ProductSyncController::class, 'history'])->name('history');
    Route::get('/show/{sync}', [ProductSyncController::class, 'show'])->name('show');
    Route::get('/status/{sync}', [ProductSyncController::class, 'getStatus'])->name('status');
});
