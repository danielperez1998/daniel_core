<?php

use Illuminate\Support\Facades\Route;
use App\App_ordenes\Jobs\NotifyPendingOrders;

// prefijo app-oc

Route::get('/test-notification', function () {
    NotifyPendingOrders::dispatch();
    return response()->json([
        'success' => true,
        'message' => 'Notificación enviada'
    ]);
});