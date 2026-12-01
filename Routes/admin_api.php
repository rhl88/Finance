<?php

use App\Apps\Finance\Controllers\Admin\AccountController;
use App\Apps\Finance\Controllers\Admin\CurrencyTypeController;
use App\Apps\Finance\Controllers\Admin\PayoutAccountController;
use App\Apps\Finance\Controllers\Admin\SettingsController;
use App\Apps\Finance\Controllers\Admin\SourceChannelController;
use App\Apps\Finance\Controllers\Admin\TransactionController;
use App\Apps\Finance\Controllers\Admin\WithdrawalController;
use App\Apps\Finance\Middleware\AdminPermission;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->group(function () {
    // 资金类型下拉数据被流水/账户/提现多个页面共用，持有任一查看权限即可读取
    Route::get('currency-types/all', [CurrencyTypeController::class, 'all'])
        ->middleware(
            AdminPermission::class . ':finance.transaction.view,finance.account.view,finance.currency_type.manage'
        );

    Route::prefix('currency-types')
        ->middleware(AdminPermission::class . ':finance.currency_type.manage')
        ->controller(CurrencyTypeController::class)->group(function () {
            Route::get('/', 'index');
            Route::post('/', 'store');
            Route::get('{id}', 'show');
            Route::put('{id}', 'update');
            Route::delete('{id}', 'destroy');
            Route::put('{id}/status', 'updateStatus');
        });

    Route::prefix('accounts')
        ->middleware(AdminPermission::class . ':finance.account.view')
        ->controller(AccountController::class)->group(function () {
            Route::get('/', 'index');
            Route::get('{id}', 'show');
        });

    Route::post('accounts/adjust', [AccountController::class, 'adjust'])
        ->middleware(AdminPermission::class . ':finance.account.adjust');

    Route::prefix('source-channels')
        ->middleware(AdminPermission::class . ':finance.manage')
        ->controller(SourceChannelController::class)->group(function () {
            Route::get('/', 'index');
            Route::put('{id}', 'update');
        });

    Route::prefix('transactions')
        ->middleware(AdminPermission::class . ':finance.transaction.view')
        ->controller(TransactionController::class)->group(function () {
            Route::get('/', 'index');
        });

    Route::get('withdrawals', [WithdrawalController::class, 'index'])
        ->middleware(AdminPermission::class . ':finance.withdraw.view');

    Route::post('withdrawals/{id}/audit', [WithdrawalController::class, 'audit'])
        ->middleware(AdminPermission::class . ':finance.withdraw.audit');

    Route::prefix('payout-accounts')
        ->middleware(AdminPermission::class . ':finance.account.view')
        ->controller(PayoutAccountController::class)->group(function () {
            Route::get('/', 'index');
            Route::post('/', 'store');
            Route::delete('{id}', 'destroy');
        });

    Route::prefix('settings')
        ->middleware(AdminPermission::class . ':finance.setting.manage')
        ->controller(SettingsController::class)->group(function () {
            Route::get('/', 'show');
            Route::put('/', 'update');
        });
});
