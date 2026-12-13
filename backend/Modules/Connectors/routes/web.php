<?php

use Illuminate\Support\Facades\Route;
use Modules\Connectors\Http\Controllers\ConnectorsController;

Route::resource('connectors', ConnectorsController::class)->only('index')->names('connectors');
