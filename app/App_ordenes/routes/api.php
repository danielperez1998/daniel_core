<?php

use Illuminate\Support\Facades\Route;

use App\App_ordenes\Controllers\Api\AppController;
Route::middleware(['auth:sanctum'])->group(function () { // inventario app
    Route::post('getNotificaciones', [AppController::class, 'getNotificaciones']);
});

use App\App_ordenes\Controllers\Api\OcController;
Route::middleware(['auth:sanctum', 'Action:1'])->group(function () { // inventario app
    // ...
    Route::post('getDetalleOc', [OcController::class, 'getDetalleOc']);
    Route::post('getOc', [OcController::class, 'getOc']);
    Route::post('aprobarOcs', [OcController::class, 'aprobarOcs']);
    Route::post('rechazarOc', [OcController::class, 'rechazarOcs']);

});