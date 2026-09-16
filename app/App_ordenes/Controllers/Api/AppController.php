<?php

namespace App\App_ordenes\Controllers\Api;

use Illuminate\Http\Request;

use App\App_ordenes\Models\Notification;
use Illuminate\Support\Facades\Auth;

class AppController
{
    public function getNotificaciones(Request $request){
  
        $request->validate([
            'lastId' => ['integer',],
        ]);

        $user = Auth::user();
        /** @var \App\Models\DanielCore\Usuario $user */
        
        $data = $request->json()->all();
        $modelNotify = new Notification();
        $notificaciones = $modelNotify->getNotificaciones($data["lastId"],$user->id); 
        return response()->json($notificaciones, 200);

    }
}
