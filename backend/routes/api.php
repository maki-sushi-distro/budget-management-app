<?php

use App\Http\Controllers\Api\V1\Auth\EmailVerificationController;
use App\Http\Controllers\Api\V1\Auth\PasswordResetController;
use App\Http\Controllers\Api\V1\Auth\RegistrationController;
use App\Http\Controllers\Api\V1\Auth\SessionController;
use App\Http\Controllers\Api\V1\BudgetController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\ExpenseController;
use App\Http\Controllers\Api\V1\ReportController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', fn () => ['status' => 'ok']);

    Route::post('/register', RegistrationController::class)->middleware('throttle:5,1');
    Route::post('/login', [SessionController::class, 'login'])->middleware('throttle:5,1');
    Route::post('/password/forgot', [PasswordResetController::class, 'forgot'])->middleware('throttle:5,1');
    Route::post('/password/verify-otp', [PasswordResetController::class, 'verify'])->middleware('throttle:10,1');
    Route::post('/password/reset', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1');

    Route::middleware(['auth:sanctum', 'auth.version', 'throttle:10,1'])->group(function (): void {
        Route::post('/email/verify-otp', [EmailVerificationController::class, 'verify']);
        Route::post('/email/resend-otp', [EmailVerificationController::class, 'resend']);
    });

    Route::middleware(['auth:sanctum', 'auth.version'])->group(function (): void {
        Route::post('/logout', [SessionController::class, 'logout']);
        Route::get('/me', [SessionController::class, 'me']);

        Route::middleware('identity.verified')->group(function (): void {
            Route::get('/categories', [CategoryController::class, 'index']);
            Route::post('/categories', [CategoryController::class, 'store']);
            Route::patch('/categories/{category}', [CategoryController::class, 'update']);
            Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);
            Route::post('/categories/{category}/merge', [CategoryController::class, 'merge']);
            Route::get('/budgets/{month}', [BudgetController::class, 'show']);
            Route::put('/budgets/{month}', [BudgetController::class, 'update']);
            Route::get('/expenses', [ExpenseController::class, 'index']);
            Route::post('/expenses', [ExpenseController::class, 'store']);
            Route::patch('/expenses/{expense}', [ExpenseController::class, 'update']);
            Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy']);
            Route::get('/dashboard', DashboardController::class);
            Route::get('/reports/monthly', [ReportController::class, 'monthly']);
            Route::get('/reports/weekly', [ReportController::class, 'weekly']);
        });
    });
});
