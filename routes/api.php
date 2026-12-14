<?php

use App\Http\Controllers\Api\AttemptController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\StudentController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::get('/assets/{asset}/download', [ContentController::class, 'downloadAsset'])
    ->name('api.assets.download');

Route::middleware(['auth:sanctum', 'active', 'role:student'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/bootstrap', [ContentController::class, 'bootstrap']);
    Route::get('/dashboard', [StudentController::class, 'dashboard']);
    Route::get('/regions', [ContentController::class, 'regions']);
    Route::get('/topics', [ContentController::class, 'topics']);
    Route::get('/questions', [ContentController::class, 'questions']);
    Route::get('/quizzes', [ContentController::class, 'quizzes']);
    Route::get('/packs/manifest', [ContentController::class, 'packManifest']);

    Route::get('/attempts', [StudentController::class, 'history']);
    Route::get('/attempts/{attempt}', [StudentController::class, 'showAttempt']);
    Route::get('/attempts/{attempt}/result', [StudentController::class, 'result']);

    Route::post('/quizzes/{quiz}/attempts', [AttemptController::class, 'start']);
    Route::post('/practice/cbme/{topicId}/attempts', [AttemptController::class, 'startPracticeCbme']);
    Route::post('/practice/regions/{regionId}/attempts', [AttemptController::class, 'startPracticeRegion']);
    Route::post('/attempts/{attempt}/answer', [AttemptController::class, 'answer']);
    Route::post('/attempts/{attempt}/submit', [AttemptController::class, 'submit']);
    Route::post('/answers/sync', [AttemptController::class, 'syncLogs']);
});
