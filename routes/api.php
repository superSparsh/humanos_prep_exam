<?php

use App\Http\Controllers\Api\AttemptController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ContentController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::get('/assets/{asset}/download', [ContentController::class, 'downloadAsset'])
    ->name('api.assets.download');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/bootstrap', [ContentController::class, 'bootstrap']);
    Route::get('/regions', [ContentController::class, 'regions']);
    Route::get('/topics', [ContentController::class, 'topics']);
    Route::get('/questions', [ContentController::class, 'questions']);
    Route::get('/quizzes', [ContentController::class, 'quizzes']);
    Route::get('/packs/manifest', [ContentController::class, 'packManifest']);

    Route::post('/quizzes/{quiz}/attempts', [AttemptController::class, 'start']);
    Route::post('/attempts/{attempt}/answer', [AttemptController::class, 'answer']);
    Route::post('/attempts/{attempt}/submit', [AttemptController::class, 'submit']);
    Route::post('/answers/sync', [AttemptController::class, 'syncLogs']);
});
