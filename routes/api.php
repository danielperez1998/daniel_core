<?php

use Illuminate\Support\Facades\Route;


use App\Http\Controllers\DanielCore\Login\LoginController as CoreLoginCtr;

Route::post('santum/loginAppValidate', [CoreLoginCtr::class, 'loginAppValidate']); // sin sesion

use App\Http\Controllers\AppOc\AppController as AppCtr;
Route::middleware(['auth:sanctum'])->group(function () { // inventario app
    Route::post('santum/logoutApp', [CoreLoginCtr::class, 'logoutApp']); // sin sesion

    Route::post('santum/getNotificaciones', [AppCtr::class, 'getNotificaciones']);
});

use App\Http\Controllers\AppOc\OcController as AppOcCtr;
Route::middleware(['auth:sanctum', 'Action:1'])->group(function () { // inventario app
    
    // ...
    Route::post('santum/getDetalleOc', [AppOcCtr::class, 'getDetalleOc']);
    Route::post('santum/getOc', [AppOcCtr::class, 'getOc']);
    Route::post('santum/aprobarOcs', [AppOcCtr::class, 'aprobarOcs']);
    Route::post('santum/rechazarOc', [AppOcCtr::class, 'rechazarOcs']);

});


