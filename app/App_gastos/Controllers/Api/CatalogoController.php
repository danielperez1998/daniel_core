<?php

namespace App\App_gastos\Controllers\Api;

use Illuminate\Http\Request;
use App\App_gastos\Models\Catalogo;

use Illuminate\Support\Facades\Auth;

class CatalogoController
{

    public function getCatalogo(Request $request){

        $user = Auth::user();
        /** @var \App\Core\Models\Usuario $user */

        $modelCatalogo = new Catalogo;
        $result = $modelCatalogo->getCatalogo($user->id);

        if($result["val"]){

            $data = [
                "politicas" => $result["politicas"],
                "monedas"   => $result["monedas"],
                "tarifa_km" => $result["tarifa_km"],
            ];

            logger()->info(
                "Respuesta configuración:\n" .
                json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            );
            return response()->json([
                "politicas" => $result["politicas"],
                "monedas" => $result["monedas"],
                "tarifa_km" => $result["tarifa_km"],
            ], 200);
        }else{
            return response()->json([
                "message" => $result["message"],
            ], 409);
        }
    }

}
