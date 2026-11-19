<?php


namespace App\App_gastos\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;

class AppGastosServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->loadViewsFrom(
            app_path('App_gastos/Resources/views'),
            'app_gastos'
        );

        Route::prefix('app-gastos')
            ->middleware('web')
            ->group(app_path('App_gastos/routes/web.php'));

        Route::prefix('app-gastos/api')
            ->middleware('api')
            ->group(app_path('App_gastos/routes/api.php'));
    }
}
