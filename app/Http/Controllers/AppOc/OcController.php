<?php

namespace App\Http\Controllers\AppOc;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AppOc\Oc;

use Illuminate\Support\Facades\Auth;

class OcController extends Controller
{

    public function rechazarOcs(Request $request){
        
        $request->validate([
            'arrOc' => ['required', 'array', 'size:1'],
            'arrOc.*.id' => ['required', 'integer'],
            'arrOc.*.motivo' => ['required', 'string'],
        ]);

        $user = Auth::user();
        $data = $request->json()->all();
        $modelOc = new Oc;
        if($user->fk_origin == 2){
            $result =  $modelOc->rechazarOcs($data["arrOc"],$user->fk_externo);

            if($result["val"]){

                return response()->json([
                    "arrOc" => $result["arrOc"],
                ], 200);

            }else{
                return response()->json("A ocurrido un error en la solicitud", 409);
            }
        }else{
            return response()->json(["mesagge" => "Origen de usuario no permitido"], 409);    
        }            
    }
    public function aprobarOcs(Request $request){
        
        $request->validate([
            'arrOc' => ['required', 'array'],
            'arrOc.*.id' => ['required', 'integer'],
        ]);

        $user = Auth::user();
        $data = $request->json()->all();
        $modelOc = new Oc;
        if($user->fk_origin == 2){
            $result =  $modelOc->aprobarOcs($data["arrOc"],$user->fk_externo);

            if($result["val"]){

                return response()->json([
                    "arrOc" => $result["arrOc"],
                ], 200);

            }else{
                return response()->json("A ocurrido un error en la solicitud", 409);
            }
        }else{
            return response()->json(["mesagge" => "Origen de usuario no permitido"], 409);    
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

            $result =  $modelOc->getDetalleOc($data["idOc"],$user->fk_externo);
            if($result["val"]){
                
                return response()->json([
                    "detalle" => $result["detalle"],
                    "cabecera" => $result["cabecera"],
                ], 200);

            }else{
                return response()->json($result["message"], 409);    
            }
        }else{
            return response()->json(["mesagge" => "Origen de usuario no permitido"], 409);    
        }
    }


    public function getOc(Request $request){

        $user = Auth::user();
        /** @var \App\Models\DanielCore\Usuario $user */
        
        $data = $request->json()->all();
        $modelOc = new Oc;

        if($user->fk_origin == 2){
            $ordenes =  $modelOc->getOc($user->fk_externo);
            
            return response()->json($ordenes, 200);    
        }else{
            return response()->json(["mesagge" => "Origen de usuario no permitido"], 409);    
        }

    }

}
