<?php

use Illuminate\Support\Facades\Route;
use Modules\Accounts\Http\Controllers\AuthController;

Route::prefix('v1/auth')->name('auth.')->group(function () {
    // Accès libre : il faut pouvoir s'inscrire et se connecter sans token.
    Route::post('register', [AuthController::class, 'register'])->name('register');
    Route::post('login', [AuthController::class, 'login'])->name('login');

    // Accès protégé : token Sanctum obligatoire.
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('me', [AuthController::class, 'me'])->name('me');
    });
});
