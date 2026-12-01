<?php

use App\Apps\Finance\Controllers\Admin\ViewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ViewController::class, 'currencyTypeIndex']);
Route::get('/currency-types', [ViewController::class, 'currencyTypeIndex']);
Route::get('/currency-types/form', [ViewController::class, 'currencyTypeForm']);
Route::get('/source-channels', [ViewController::class, 'sourceChannelIndex']);
Route::get('/accounts', [ViewController::class, 'accountIndex']);
Route::get('/accounts/adjust', [ViewController::class, 'accountAdjust']);
Route::get('/accounts/payout', [ViewController::class, 'payoutAccountIndex']);
Route::get('/transactions', [ViewController::class, 'transactionIndex']);
Route::get('/withdrawals', [ViewController::class, 'withdrawalIndex']);
Route::get('/settings', [ViewController::class, 'settingsIndex']);
