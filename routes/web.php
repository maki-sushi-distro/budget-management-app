<?php

use App\Http\Controllers\Auth\GoogleAuthenticationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/auth/google/redirect', [GoogleAuthenticationController::class, 'redirect']);
Route::get('/auth/google/callback', [GoogleAuthenticationController::class, 'callback']);
