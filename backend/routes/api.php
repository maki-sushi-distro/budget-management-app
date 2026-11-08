<?php

use App\Http\Controllers\Api\V1\Auth\EmailVerificationController;
use App\Http\Controllers\Api\V1\Auth\PasswordResetController;
use App\Http\Controllers\Api\V1\Auth\RegistrationController;
use App\Http\Controllers\Api\V1\Auth\SessionController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', fn () => ['status' => 'ok']);

    Route::post('/register', RegistrationController::class)->middleware('throttle:5,1');
    Route::post('/login', [SessionController::class, 'login'])->middleware('throttle:5,1');
    Route::post('/password/forgot', [PasswordResetController::class, 'forgot']);
    Route::post('/password/verify-otp', [PasswordResetController::class, 'verify'])->middleware('throttle:10,1');
    Route::post('/password/reset', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1');

    Route::middleware(['auth:sanctum', 'throttle:10,1'])->group(function (): void {
        Route::post('/email/verify-otp', [EmailVerificationController::class, 'verify']);
        Route::post('/email/resend-otp', [EmailVerificationController::class, 'resend']);
    });

    Route::middleware(['auth:sanctum', 'auth.version'])->group(function (): void {
        Route::post('/logout', [SessionController::class, 'logout']);
        Route::get('/me', [SessionController::class, 'me']);
    });
});
