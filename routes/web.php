<?php

use Illuminate\Support\Facades\Route;


//core rutas

use App\Http\Controllers\DanielCore\Login\LoginController as CoreLoginCtr;
Route::redirect('/', '/core/login');
Route::get('/core/login', [CoreLoginCtr::class, 'showLogin'])->name('coreLogin');
Route::post('/core/api/cerrarSesion', [CoreLoginCtr::class, 'logout']); // sin sesion
Route::post('/core/api/loginValidate', [CoreLoginCtr::class, 'loginValidate']); // sin sesion

//core user mantenedor
use App\Http\Controllers\DanielCore\Usuario\UsuarioController as CoreUserCtr;
Route::middleware(['auth',"Action:1"])->group(function () {// administrar usuarios | core
    Route::get('/core/usuarios', [CoreUserCtr::class, 'viewCrudUsuario'])->name('core_usuarios');
    Route::post('/core/api/getDataUserCrud', [CoreUserCtr::class, 'getDataUserCrud']);
    Route::post('/core/api/getDataUserEdit', [CoreUserCtr::class, 'getDataUserEdit']);

});
Route::get('/llegadaSistem', )->name('sistemHome');
