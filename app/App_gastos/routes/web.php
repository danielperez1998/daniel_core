<?php

use Illuminate\Support\Facades\Route;
use App\App_gastos\Service\MenuService;
// prefijo app-gastos
Route::middleware(['auth'])->group(function (){
    Route::get('/', function () {

        $menuService = new MenuService(session('actions', []));
        $first = $menuService->getfirstWebRoute();

        if ($first) {
            return redirect()->to(
                url()->current().$first['route']
            );
        }

        return response()->view('core::Error.error_view', [
            'title' => 'Sin secciones disponibles',
            'message' => 'No tienes permisos para acceder a ninguna sección de este sistema.',
            'backUrl' => route('home'),
            'backText' => 'Volver al inicio',
            'code' => 403,
        ], 403);

    });
});


use App\App_gastos\Controllers\Web\GastoController;
Route::middleware(['auth', 'Action:4'])->group(function () { // rendicion de gastos web
    Route::get('/gastos/{any?}', [GastoController::class, 'viewGastos'])->where('any', '.*')->name('appGastosGastos');
    Route::post('/json/getGastos', [GastoController::class, 'getGastos']);
});
