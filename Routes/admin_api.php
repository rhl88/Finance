<?php

use App\Apps\Finance\Controllers\Admin\AccountController;
use App\Apps\Finance\Controllers\Admin\CurrencyTypeController;
use App\Apps\Finance\Controllers\Admin\SourceChannelController;
use App\Apps\Finance\Controllers\Admin\TransactionController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->group(function () {
    Route::prefix('currency-types')->controller(CurrencyTypeController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('all', 'all');
        Route::get('{id}', 'show');
        Route::put('{id}', 'update');
        Route::delete('{id}', 'destroy');
        Route::put('{id}/status', 'updateStatus');
    });

    Route::prefix('accounts')->controller(AccountController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('{id}', 'show');
        Route::post('adjust', 'adjust');
    });

    Route::prefix('source-channels')->controller(SourceChannelController::class)->group(function () {
        Route::get('/', 'index');
        Route::put('{id}', 'update');
    });

    Route::prefix('transactions')->controller(TransactionController::class)->group(function () {
        Route::get('/', 'index');
    });
});
