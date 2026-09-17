<?php

use Illuminate\Support\Facades\Route;

use App\Core\Controllers\Web\LoginController;


//falta la rutade llegada para el core,
// ya estan las del sistema fuera aqui en el de rutas de laravel que usa las funciones del core
// este modulo necesita una ruta vacia que ya considera /core
//y esa debe validar que accesos a este sistema tiene y enviar a la priemra ruta o a una vista sin permisos

Route::post('/json/cerrarSesion', [LoginController::class, 'logout']); // sin sesion
Route::post('/json/loginValidate', [LoginController::class, 'loginValidate']); // sin sesion
Route::middleware(['auth'])->group(function () {// usuario sin ningun permiso que tenga vista
    Route::get('/sinPermisos', [LoginController::class, 'sinPermisos'])->name('sinPermisos');
});

//core user mantenedor
use App\Core\Controllers\Web\UsuarioController;
Route::middleware(['auth',"Action:2"])->group(function () {// administrar usuarios | core
    Route::get('/usuarios', [UsuarioController::class, 'viewCrudUsuario'])->name('coreUsuarios');
    Route::post('/json/getDataUserCrud', [UsuarioController::class, 'getDataUserCrud']);
    Route::post('/json/getDataUserEdit', [UsuarioController::class, 'getDataUserEdit']);
    Route::post('/json/updateUserEdit', [UsuarioController::class, 'updateUserEdit']);
    Route::post('/json/getUserMaestro', [UsuarioController::class, 'getUserMaestro']);
    Route::post('/json/bloquearUsuario', [UsuarioController::class, 'bloquearUsuario']);
    Route::post('/json/desbloquearUsuario', [UsuarioController::class, 'desbloquearUsuario']);
    Route::post('/json/agregarUserMaestro', [UsuarioController::class, 'agregarUserMaestro']);
});

Route::middleware(['auth',"Action:3"])->group(function () {

    Route::get('/hola', function () {
        return 'Hola';
    });

});