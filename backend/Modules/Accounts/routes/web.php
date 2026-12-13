<?php

use Illuminate\Support\Facades\Route;
use Modules\Accounts\Http\Controllers\AccountsController;

Route::resource('accounts', AccountsController::class)->only('index')->names('accounts');
