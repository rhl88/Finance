<?php

use App\Apps\Finance\Controllers\User\AccountController;
use App\Apps\Finance\Controllers\User\PayoutAccountController;
use App\Apps\Finance\Controllers\User\WithdrawalController;
use Illuminate\Support\Facades\Route;

Route::get('/accounts', [AccountController::class, 'index']);
Route::get('/transactions', [AccountController::class, 'transactions']);
Route::get('/currency-types', [AccountController::class, 'currencyTypes']);
Route::get('/settings', [AccountController::class, 'settings']);

Route::prefix('payout-accounts')->controller(PayoutAccountController::class)->group(function () {
    Route::get('/', 'index');
    Route::post('/', 'store');
    Route::put('{id}', 'update');
    Route::delete('{id}', 'destroy');
});

Route::prefix('withdrawals')->controller(WithdrawalController::class)->group(function () {
    Route::get('/', 'index');
    Route::post('/', 'store');
});
