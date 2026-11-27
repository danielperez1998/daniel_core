<?php

namespace App\Core\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Core\Models\Notificacion;

class NotificacionController
{
    public function getNotificaciones(Request $request){

        $request->validate([
            'lastId' => ['required', 'integer'],
            'app' => ['required', 'string'],
        ]);

        $data = $request->json()->all();
        $modelNotificacion = new Notificacion();

        $app = $modelNotificacion->getAppByCodigo($data["app"]);
        if(!$app){
            return response()->json([
                'message' => 'app no válida',
            ], 422);
        }

        $user = Auth::user();
        $notificaciones = $modelNotificacion->getBandeja($user->id, $app->id, $data["lastId"]);

        return response()->json($notificaciones, 200);
    }

    public function marcarNotificacionLeida(Request $request){

        $request->validate([
            'id' => ['required', 'integer'],
            'app' => ['required', 'string'],
        ]);

        $data = $request->json()->all();
        $modelNotificacion = new Notificacion();

        $app = $modelNotificacion->getAppByCodigo($data["app"]);
        if(!$app){
            return response()->json([
                'message' => 'app no válida',
            ], 422);
        }

        $user = Auth::user();
        if(!$modelNotificacion->marcarLeida($data["id"], $user->id, $app->id)){
            return response()->json([
                'message' => 'notificación no encontrada',
            ], 404);
        }

        return response()->json([
            'message' => 'ok',
        ], 200);
    }
}
