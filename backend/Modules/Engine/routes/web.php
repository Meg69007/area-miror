<?php

use Illuminate\Support\Facades\Route;
use Modules\Engine\Http\Controllers\EngineController;

Route::resource('engines', EngineController::class)->only('index')->names('engine');
