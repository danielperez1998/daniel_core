<?php


namespace App\Core\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;

class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {

        $this->loadViewsFrom(
            app_path('Core/Resources/views'),
            'core'
        );

        

        Route::prefix('core')
            ->middleware('web')
            ->group(app_path('Core/routes/web.php'));

        Route::prefix('core/api')
            ->middleware('api')
            ->group(app_path('Core/routes/api.php'));
    }
}