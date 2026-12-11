<?php

use Illuminate\Support\Facades\Route;
// prefijo app-gastos

use App\App_gastos\Controllers\Web\GastoController;
Route::middleware(['auth', 'Action:4,5'])->group(function () { // entrada a la spa (rendicion o aprobacion)
    Route::get('/', function () {
        return redirect()->route('appGastosGastos');
    });
    Route::get('/gastos/{any?}', [GastoController::class, 'viewGastos'])->where('any', '.*')->name('appGastosGastos');
});

Route::middleware(['auth', 'Action:4'])->group(function () { // rendicion de gastos web
    Route::post('/json/getGastos', [GastoController::class, 'getGastos']);
});

use App\App_gastos\Controllers\Web\ApkController;
Route::middleware(['auth', 'Action:4,5'])->group(function () { // descarga apk app (rendicion o aprobacion)
    Route::get('/descargar-apk', [ApkController::class, 'descargarApk'])->name('appGastosDescargarApk');
});
