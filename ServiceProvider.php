<?php

namespace App\Apps\Finance;

use App\Apps\Finance\Middleware\ForceJsonResponse;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path('app/Apps/Finance/Config/finance.php'),
            'apps.finance'
        );
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
    }

    protected function registerRoutes(): void
    {
        Route::prefix('admin/finance')
            ->namespace('App\Apps\Finance\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/Finance/Routes/admin.php'));

        Route::prefix('admin/finance')
            ->namespace('App\Apps\Finance\Controllers\Admin')
            ->middleware(['web', 'auth:admin', ForceJsonResponse::class])
            ->group(base_path('app/Apps/Finance/Routes/admin_api.php'));

        Route::prefix('user/finance')
            ->namespace('App\Apps\Finance\Controllers\User')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/Finance/Routes/user.php'));

        Route::prefix('api/user/finance')
            ->namespace('App\Apps\Finance\Controllers\User')
            ->middleware(['web', 'auth:web', ForceJsonResponse::class])
            ->group(base_path('app/Apps/Finance/Routes/user_api.php'));
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/Finance/Views'),
            'finance'
        );
    }
}
