<?php

use App\Apps\Finance\Controllers\User\AccountController;
use Illuminate\Support\Facades\Route;

Route::get('/accounts', [AccountController::class, 'index']);
Route::get('/transactions', [AccountController::class, 'transactions']);
Route::get('/currency-types', [AccountController::class, 'currencyTypes']);
