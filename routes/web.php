<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('daniel_core.login.login_origin');
});
