<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\QuizController;
use Illuminate\Support\Facades\Route;

// API untuk aplikasi Flutter YoPython. Semua respons berupa JSON.

Route::middleware('throttle:10,1')->group(function () {
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/register/verify', [AuthController::class, 'verifyRegistration']);
    Route::post('/auth/register/resend', [AuthController::class, 'resendRegistration']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/forgot-password', [PasswordResetController::class, 'forgot']);
    Route::post('/auth/reset-password', [PasswordResetController::class, 'reset']);
});

Route::middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::get('/me', [ProfileController::class, 'show']);
    Route::patch('/me', [ProfileController::class, 'update']);
    Route::get('/leaderboard', [ProfileController::class, 'leaderboard']);

    Route::get('/curriculum', [QuizController::class, 'curriculum']);
    Route::post('/lessons/{lesson:slug}/start', [QuizController::class, 'startLesson']);
    Route::post('/units/{unit}/skip/start', [QuizController::class, 'startSkip'])->whereNumber('unit');
    Route::get('/practice', [QuizController::class, 'practiceInfo']);
    Route::post('/practice/start', [QuizController::class, 'startPractice']);
    Route::post('/attempts/{attempt}/answer', [QuizController::class, 'answer'])->middleware('throttle:30,1');
    Route::post('/attempts/{attempt}/finish', [QuizController::class, 'finish']);
});
