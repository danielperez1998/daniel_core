<?php

use Illuminate\Support\Facades\Route;
use App\App_ordenes\Jobs\NotifyPendingOrders;
use App\App_ordenes\Service\MenuService;
// prefijo app-oc
Route::middleware(['auth'])->group(function (){
    Route::get('/', function () {


        $menuService = new MenuService(session('actions', []));
        $menu = $menuService->getMenuWeb();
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


use App\App_ordenes\Controllers\Web\OcController;
Route::middleware(['auth', 'Action:3'])->group(function () { // ordenes de compra web
    Route::get('/ordenes/{any?}', [OcController::class, 'viewOrdenes'])->where('any', '.*')->name('appOcOrdenes');
    Route::post('/json/getOc', [OcController::class, 'getOc']);
    Route::post('/json/getDetalleOc', [OcController::class, 'getDetalleOc']);
    Route::post('/json/aprobarOcs', [OcController::class, 'aprobarOcs']);
    Route::post('/json/rechazarOc', [OcController::class, 'rechazarOcs']);
});

use App\App_ordenes\Controllers\Web\ApkController;
Route::middleware(['auth', 'Action:1'])->group(function () { // descarga apk app
    Route::get('/descargar-apk', [ApkController::class, 'descargarApk'])->name('appOcDescargarApk');
});


Route::get('/test-notification', function () {
    NotifyPendingOrders::dispatch();
    return response()->json([
        'success' => true,
        'message' => 'Notificación enviada'
    ]);
});

Route::get('/contacto', function () {
    return view('app_ordenes::Contacto.contacto', []);
});
Route::get('/privacidad', function () {
    return view('app_ordenes::Privacidad.privacidad', []);
});