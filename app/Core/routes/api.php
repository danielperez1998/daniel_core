<?php

use Illuminate\Support\Facades\Route;

use App\Core\Controllers\Api\LoginController;
Route::post('loginAppValidate', [LoginController::class, 'loginAppValidate']); // sin sesion

Route::middleware(['auth:sanctum'])->group(function () { // inventario app
    Route::post('logoutApp', [LoginController::class, 'logoutApp']); // sin sesion
    Route::post('tokenRefresh', [LoginController::class, 'tokenRefresh']); // sin sesion
    Route::post('registrarTokenFmc', [LoginController::class, 'registrarTokenFmc']); // sin sesion
});

use App\Core\Controllers\Api\NotificacionController;
Route::middleware(['auth:sanctum'])->group(function () { // bandeja de notificaciones por app
    Route::post('getNotificaciones', [NotificacionController::class, 'getNotificaciones']);
    Route::post('marcarNotificacionLeida', [NotificacionController::class, 'marcarNotificacionLeida']);
});