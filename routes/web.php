<?php

use Illuminate\Support\Facades\Route;


//todas las acciones que tengan una view deben estar asociadas a un item del menu de donde se accede
// el menu es el sistema de navegacion

//core rutas

use App\Http\Controllers\DanielCore\Login\LoginController as CoreLoginCtr;
Route::redirect('/', '/core/login');
Route::get('/core/login', [CoreLoginCtr::class, 'showLogin'])->name('coreLogin');
Route::post('/core/api/cerrarSesion', [CoreLoginCtr::class, 'logout']); // sin sesion
Route::post('/core/api/loginValidate', [CoreLoginCtr::class, 'loginValidate']); // sin sesion

Route::middleware(['auth'])->group(function () {// usuario sin ningun permiso que tenga vista
    Route::get('/sinPermisos', [CoreLoginCtr::class, 'sinPermisos'])->name('sinPermisos');
});

//core user mantenedor
use App\Http\Controllers\DanielCore\Usuario\UsuarioController as CoreUserCtr;
Route::middleware(['auth',"Action:2"])->group(function () {// administrar usuarios | core
    Route::get('/core/usuarios', [CoreUserCtr::class, 'viewCrudUsuario'])->name('coreUsuarios');
    Route::post('/core/api/getDataUserCrud', [CoreUserCtr::class, 'getDataUserCrud']);
    Route::post('/core/api/getDataUserEdit', [CoreUserCtr::class, 'getDataUserEdit']);
    Route::post('/core/api/updateUserEdit', [CoreUserCtr::class, 'updateUserEdit']);
    Route::post('/core/api/getUserMaestro', [CoreUserCtr::class, 'getUserMaestro']);
    Route::post('/core/api/bloquearUsuario', [CoreUserCtr::class, 'bloquearUsuario']);
    Route::post('/core/api/desbloquearUsuario', [CoreUserCtr::class, 'desbloquearUsuario']);
    Route::post('/core/api/agregarUserMaestro', [CoreUserCtr::class, 'agregarUserMaestro']);
});

use App\Jobs\NotifyPendingOrders;

Route::get('/test-notification', function () {

    NotifyPendingOrders::dispatch();

    return response()->json([
        'success' => true,
        'message' => 'Notificación enviada'
    ]);
});

