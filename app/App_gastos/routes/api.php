<?php

use Illuminate\Support\Facades\Route;

use App\App_gastos\Controllers\Api\GastoController;
Route::middleware(['auth:sanctum', 'Action:4'])->group(function () { // rendicion de gastos app
    Route::post('getGastos', [GastoController::class, 'getGastos']);
    Route::post('getGastosPagados', [GastoController::class, 'getGastosPagados']);
    Route::post('getGasto', [GastoController::class, 'getGasto']);
    Route::post('crearGastoMonto', [GastoController::class, 'crearGastoMonto']);
    Route::post('crearGastoDistancia', [GastoController::class, 'crearGastoDistancia']);
    Route::post('getComprobante', [GastoController::class, 'getComprobante']);
    Route::post('editarGasto', [GastoController::class, 'editarGasto']);
    Route::post('eliminarGasto', [GastoController::class, 'eliminarGasto']);
});

use App\App_gastos\Controllers\Api\CatalogoController;
Route::middleware(['auth:sanctum', 'Action:4'])->group(function () { // rendicion de gastos app
    Route::post('getCatalogo', [CatalogoController::class, 'getCatalogo']);
});

use App\App_gastos\Controllers\Api\RendicionController;
Route::middleware(['auth:sanctum', 'Action:4'])->group(function () { // rendicion de gastos app
    Route::post('getRendiciones', [RendicionController::class, 'getRendiciones']);
    Route::post('getRendicionesPagadas', [RendicionController::class, 'getRendicionesPagadas']);
    Route::post('getRendicion', [RendicionController::class, 'getRendicion']);
    Route::post('crearRendicion', [RendicionController::class, 'crearRendicion']);
    Route::post('quitarGastoRendicion', [RendicionController::class, 'quitarGastoRendicion']);
    Route::post('agregarGastosRendicion', [RendicionController::class, 'agregarGastosRendicion']);
    Route::post('enviarRendicion', [RendicionController::class, 'enviarRendicion']);
    Route::post('corregirRendicion', [RendicionController::class, 'corregirRendicion']);
    Route::post('eliminarRendicion', [RendicionController::class, 'eliminarRendicion']);
    Route::post('editarDescripcionRendicion', [RendicionController::class, 'editarDescripcionRendicion']);
    Route::post('recordarAprobador', [RendicionController::class, 'recordarAprobador']);
});

use App\App_gastos\Controllers\Api\AprobacionController;
Route::middleware(['auth:sanctum', 'Action:5'])->group(function () { // aprobacion de rendiciones app
    Route::post('getAprobaciones', [AprobacionController::class, 'getAprobaciones']);
    Route::post('getAprobacionesRevisadas', [AprobacionController::class, 'getAprobacionesRevisadas']);
    Route::post('getAprobacion', [AprobacionController::class, 'getAprobacion']);
    Route::post('getComprobanteAprobacion', [AprobacionController::class, 'getComprobanteAprobacion']);
    Route::post('aprobarRendicion', [AprobacionController::class, 'aprobarRendicion']);
    Route::post('rechazarRendicion', [AprobacionController::class, 'rechazarRendicion']);
});
