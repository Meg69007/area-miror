<?php

use Illuminate\Support\Facades\Route;
use Modules\Services\Http\Controllers\ConnectionsController;
use Modules\Services\Http\Controllers\OAuthController;

// Connected services of the current user
Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::get('services/{provider}/connect', [OAuthController::class, 'connect'])->name('services.connect');
    Route::get('connections', [ConnectionsController::class, 'index'])->name('connections.index');
    Route::delete('connections/{provider}', [ConnectionsController::class, 'destroy'])->name('connections.destroy');
});

// Called by the provider's redirect, without the AREA token: the user is
// found from the OAuth state (see OAuthStateStore).
Route::prefix('v1')->middleware('throttle:30,1')->group(function () {
    Route::get('services/{provider}/callback', [OAuthController::class, 'callback'])->name('services.callback');
});
