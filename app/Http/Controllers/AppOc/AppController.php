<?php

namespace App\Http\Controllers\AppOc;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\AppOc\Notification;
use Illuminate\Support\Facades\Auth;

class AppController extends Controller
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
