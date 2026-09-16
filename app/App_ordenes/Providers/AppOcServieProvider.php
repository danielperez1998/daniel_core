<?php


namespace App\App_ordenes\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;

class AppOcServieProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->loadViewsFrom(
            app_path('App_ordenes/Resources/views'),
            'app_ordenes'
        );

        Route::prefix('app-oc')
            ->middleware('web')
            ->group(app_path('App_ordenes/routes/web.php'));

        Route::prefix('app-oc/api')
            ->middleware('api')
            ->group(app_path('App_ordenes/routes/api.php'));
    }
}