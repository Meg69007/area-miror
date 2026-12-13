<?php

use Illuminate\Support\Facades\Route;
use Modules\Workflows\Http\Controllers\WorkflowsController;

Route::resource('workflows', WorkflowsController::class)->only('index')->names('workflows');
