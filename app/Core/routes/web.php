<?php

use Illuminate\Support\Facades\Route;

use App\Core\Controllers\Web\LoginController;
use App\Core\Service\MenuService;
//falta la rutade llegada para el core,
// ya estan las del sistema fuera aqui en el de rutas de laravel que usa las funciones del core
// este modulo necesita una ruta vacia que ya considera /core
//y esa debe validar que accesos a este sistema tiene y enviar a la priemra ruta o a una vista sin permisos

Route::post('/json/cerrarSesion', [LoginController::class, 'logout']); // sin sesion
Route::post('/json/loginValidate', [LoginController::class, 'loginValidate']); // sin sesion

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