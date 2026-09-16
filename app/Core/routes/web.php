<?php

use Illuminate\Support\Facades\Route;

use App\Core\Controllers\Web\LoginController;

Route::redirect('/', '/core/login');

Route::get('/login', [LoginController::class, 'showLogin'])->name('coreLogin');


Route::post('/json/cerrarSesion', [LoginController::class, 'logout']); // sin sesion
Route::post('/json/loginValidate', [LoginController::class, 'loginValidate']); // sin sesion

Route::middleware(['auth'])->group(function () {// usuario sin ningun permiso que tenga vista
    Route::get('/sinPermisos', [LoginController::class, 'sinPermisos'])->name('sinPermisos');
    Route::get('/home', [LoginController::class, 'home'])->name('home');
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