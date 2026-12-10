<?php

namespace App\App_ordenes\Controllers\Web;

use Illuminate\Http\Request;
use App\App_ordenes\Models\Oc;
use App\App_ordenes\Service\MenuService;

use Illuminate\Support\Facades\Auth;

class OcController
{

    public function viewOrdenes(Request $request){

        $user = Auth::user();
        /** @var \App\Models\DanielCore\Usuario $user */

        $sesion_actions = $request->attributes->get('actions');
        $actionId = $request->attributes->get('action_id');
        $menuService = new MenuService($sesion_actions, $actionId);
        $menu = $menuService->getMenuWeb();

        // no-store: el navegador no guarda la spa en cache ni en bfcache; al volver atras la pide de nuevo
        return response()->view('app_ordenes::Spa.app', [
            'sesion' => [
                'usuario' => $user->only(['id', 'nombre', 'email']), // solo lo que la UI necesita
                'menu' => $menu,
            ],
        ])->header('Cache-Control', 'no-store, private');
    }

    public function getOc(Request $request){

        $user = Auth::user();
        /** @var \App\Models\DanielCore\Usuario $user */

        $modelOc = new Oc;

        if($user->fk_origin == 2){
            $ordenes =  $modelOc->getOc($user->fk_externo,false);

            return response()->json($ordenes, 200);
        }else{
            return response()->json(["message" => "Origen de usuario no permitido"], 409);
        }
    }

    public function getDetalleOc(Request $request){

        $request->validate([
            'idOc' => ['required', 'integer'],
        ]);

        $user = Auth::user();
        /** @var \App\Models\DanielCore\Usuario $user */
        $data = $request->json()->all();
        $modelOc = new Oc;

        if($user->fk_origin == 2){

            $result =  $modelOc->getDetalleOc($data["idOc"],$user->fk_externo,false);
            if($result["val"]){

                return response()->json([
                    "detalle" => $result["detalle"],
                    "cabecera" => $result["cabecera"],
                ], 200);

            }else{
                return response()->json(["message" => $result["message"]], 409);
            }
        }else{
            return response()->json(["message" => "Origen de usuario no permitido"], 409);
        }
    }

    public function aprobarOcs(Request $request){

        $request->validate([
            'arrOc' => ['required', 'array'],
            'arrOc.*.id' => ['required', 'integer'],
        ]);

        $user = Auth::user();
        /** @var \App\Models\DanielCore\Usuario $user */
        $data = $request->json()->all();
        $modelOc = new Oc;

        if($user->fk_origin == 2){
            $result =  $modelOc->aprobarOcs($data["arrOc"],$user->fk_externo,$user->id,false);

            if($result["val"]){
                return response()->json([
                    "arrOc" => $result["arrOc"],
                ], 200);
            }else{
                return response()->json(["message" => "A ocurrido un error en la solicitud"], 409);
            }
        }else{
            return response()->json(["message" => "Origen de usuario no permitido"], 409);
        }
    }

    public function rechazarOcs(Request $request){

        $request->validate([
            'arrOc' => ['required', 'array', 'size:1'],
            'arrOc.*.id' => ['required', 'integer'],
            'arrOc.*.motivo' => ['required', 'string'],
        ]);

        $user = Auth::user();
        /** @var \App\Models\DanielCore\Usuario $user */
        $data = $request->json()->all();
        $modelOc = new Oc;

        if($user->fk_origin == 2){
            $result =  $modelOc->rechazarOcs($data["arrOc"],$user->fk_externo,$user->id,false);

            if($result["val"]){
                return response()->json([
                    "arrOc" => $result["arrOc"],
                ], 200);
            }else{
                return response()->json(["message" => "A ocurrido un error en la solicitud"], 409);
            }
        }else{
            return response()->json(["message" => "Origen de usuario no permitido"], 409);
        }
    }

}
