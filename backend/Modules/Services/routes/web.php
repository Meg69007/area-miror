<?php

use Illuminate\Support\Facades\Route;
use Modules\Services\Http\Controllers\ServicesController;

Route::resource('services', ServicesController::class)->only('index')->names('services');
