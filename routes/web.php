<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\AnatomyAssetController;
use App\Http\Controllers\Admin\QuestionController;
use App\Http\Controllers\Admin\QuizController;
use App\Http\Controllers\Admin\SystemSettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExamInviteController;
use App\Http\Controllers\Student\ExamController;
use App\Http\Controllers\Student\PracticeController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Public one-time exam links (token is Laravel-encrypted, URL-safe)
Route::get('/e/{token}', [ExamInviteController::class, 'show'])
    ->where('token', '[A-Za-z0-9_-]+')
    ->name('exam.invite.show');
Route::post('/e/{token}/start', [ExamInviteController::class, 'start'])
    ->where('token', '[A-Za-z0-9_-]+')
    ->name('exam.invite.start');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UserController::class)->except(['show']);
        Route::get('settings', [SystemSettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SystemSettingController::class, 'update'])->name('settings.update');
    });

    Route::middleware('role:admin,professor')->prefix('admin')->name('admin.')->group(function () {
        Route::get('questions/import', [QuestionController::class, 'importForm'])->name('questions.import');
        Route::post('questions/import', [QuestionController::class, 'import'])->name('questions.import.store');
        Route::get('questions/{question}/preview', [QuestionController::class, 'preview'])->name('questions.preview');
        Route::resource('questions', QuestionController::class)->except(['show']);

        Route::get('quizzes/{quiz}/preview', [QuizController::class, 'preview'])->name('quizzes.preview');
        Route::get('quizzes/{quiz}/results', [QuizController::class, 'results'])->name('quizzes.results');
        Route::get('quizzes/{quiz}/invites', [ExamInviteController::class, 'index'])->name('quizzes.invites');
        Route::post('quizzes/{quiz}/invites', [ExamInviteController::class, 'store'])->name('quizzes.invites.store');
        Route::delete('quizzes/{quiz}/invites/{invite}', [ExamInviteController::class, 'destroy'])->name('quizzes.invites.destroy');
        Route::resource('quizzes', QuizController::class)->except(['show']);

        Route::get('assets', [AnatomyAssetController::class, 'index'])->name('assets.index');
        Route::get('assets/{asset}/preview', [AnatomyAssetController::class, 'preview'])->name('assets.preview');
        Route::post('assets', [AnatomyAssetController::class, 'store'])->name('assets.store');
        Route::post('assets/remote', [AnatomyAssetController::class, 'storeRemote'])->name('assets.remote');
        Route::post('assets/sync-questions', [AnatomyAssetController::class, 'syncFromQuestions'])->name('assets.sync');
        Route::delete('assets/{asset}', [AnatomyAssetController::class, 'destroy'])->name('assets.destroy');

        Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    });

    Route::middleware('role:student,admin,professor')->prefix('practice')->name('student.practice.')->group(function () {
        Route::get('/', [PracticeController::class, 'hub'])->name('hub');
        Route::get('/cbme', [PracticeController::class, 'cbme'])->name('cbme');
        Route::get('/cbme/{topicId}/prepare', [PracticeController::class, 'prepareCbme'])->name('cbme.prepare');
        Route::post('/cbme/{topicId}/start', [PracticeController::class, 'startCbme'])->name('cbme.start');
        Route::get('/regions', [PracticeController::class, 'regions'])->name('regions');
        Route::get('/regions/{regionId}/prepare', [PracticeController::class, 'prepareRegion'])->name('regions.prepare');
        Route::post('/regions/{regionId}/start', [PracticeController::class, 'startRegion'])->name('regions.start');
    });

    Route::middleware('role:student,admin,professor')->prefix('exams')->name('student.exams.')->group(function () {
        Route::get('/', [ExamController::class, 'index'])->name('index');
        Route::get('/history', [ExamController::class, 'history'])->name('history');
        Route::get('/{quiz}/prepare', [ExamController::class, 'prepare'])->name('prepare');
        Route::post('/{quiz}/start', [ExamController::class, 'start'])->name('start');
        Route::get('/attempts/{attempt}/ready', [ExamController::class, 'ready'])->name('ready');
        Route::get('/attempts/{attempt}', [ExamController::class, 'take'])->name('take');
        Route::post('/attempts/{attempt}/answer', [ExamController::class, 'answer'])->name('answer');
        Route::post('/attempts/{attempt}/submit', [ExamController::class, 'submit'])->name('submit');
        Route::get('/attempts/{attempt}/result', [ExamController::class, 'result'])->name('result');
    });
});
