<?php

use App\Http\Controllers\Auth\GoogleAuthenticationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json(['name' => 'Budget Planner API', 'status' => 'ok']);
});

Route::get('/auth/google/redirect', [GoogleAuthenticationController::class, 'redirect']);
Route::get('/auth/google/callback', [GoogleAuthenticationController::class, 'callback']);
