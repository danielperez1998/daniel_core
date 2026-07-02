<?php

use Illuminate\Support\Facades\Route;


//core rutas
Route::redirect('/', '/core/login');
Route::get('/core/login', function () {
    return view('DanielCore.Login.login_origin');
});
