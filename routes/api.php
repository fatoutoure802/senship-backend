<?php

use App\Auth\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/start', [AuthController::class, 'start']);
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
    Route::post('/profile', [AuthController::class, 'createProfile']);
    Route::post('/create-pin', [AuthController::class, 'createPin']);
    Route::post('/login-pin', [AuthController::class, 'loginPin']);
});