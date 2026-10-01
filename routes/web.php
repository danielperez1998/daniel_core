<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

// SOLO COMO ESTA SON RUTAS DE LLEGADA ESTAN MEDIAS RARAS, EL RESTO ES MODULAR

use App\Core\Controllers\Web\LoginController;
Route::get('/login', [LoginController::class, 'showLogin'])->name('coreLogin');
Route::middleware(['auth'])->group(function () {// usuario sin ningun permiso que tenga vista
    
    Route::get('/home', [LoginController::class, 'home'])->name('home');
    
    Route::get('/Error', function(){

    });

});




