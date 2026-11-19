<?php

use Illuminate\Support\Facades\Route;

use App\App_gastos\Controllers\Api\GastoController;
Route::middleware(['auth:sanctum', 'Action:4'])->group(function () { // rendicion de gastos app
    Route::post('getGastos', [GastoController::class, 'getGastos']);
});
