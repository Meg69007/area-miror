<?php

use Illuminate\Support\Facades\Route;
use Modules\Engine\Http\Controllers\EngineController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('engines', EngineController::class)->only('index')->names('engine');
});
