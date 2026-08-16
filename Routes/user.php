<?php

use App\Apps\Finance\Controllers\User\ViewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ViewController::class, 'index']);
Route::get('/transactions', [ViewController::class, 'transactions']);
