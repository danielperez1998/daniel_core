<?php

use Illuminate\Support\Facades\Route;


//core rutas

use App\Http\Controllers\DanielCore\Login\LoginController as CoreLoginCtr;
Route::redirect('/', '/core/login');
Route::get('/core/login', [CoreLoginCtr::class, 'showLogin'])->name('coreLogin');
Route::post('/core/api/cerrarSesion', [CoreLoginCtr::class, 'logout']); // sin sesion
Route::post('/core/api/loginValidate', [CoreLoginCtr::class, 'loginValidate']); // sin sesion


Route::get('/llegadaCore', )->name('coreHome');
Route::get('/llegadaSistem', )->name('sistemHome');
