<?php

use Illuminate\Support\Facades\Route;
use Modules\Connectors\Http\Controllers\ConnectorsController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('connectors', ConnectorsController::class)->only('index')->names('connectors');
});
