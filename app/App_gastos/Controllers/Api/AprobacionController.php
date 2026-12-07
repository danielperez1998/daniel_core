<?php

namespace App\App_gastos\Controllers\Api;

use Illuminate\Http\Request;
use App\App_gastos\Models\Aprobacion;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class AprobacionController
{
    public function getAprobaciones(Request $request){

        $user = Auth::user();
        /** @var \App\Core\Models\Usuario $user */

        $modelAprobacion = new Aprobacion;
        $result = $modelAprobacion->getAprobaciones($user->id);

        if($result["val"]){
            return response()->json([
                "pendientes" => $result["pendientes"],
            ], 200);
        }else{
            return response()->json([
                "message" => $result["message"],
            ], 409);
        }
    }

    // historial de rendiciones revisadas por el usuario, paginado por cursor (scroll infinito)
    public function getAprobacionesRevisadas(Request $request){

        $user = Auth::user();
        /** @var \App\Core\Models\Usuario $user */

        $validator = Validator::make($request->all(), [
            'cursor' => 'nullable|string',
            'limite' => 'nullable|integer|min:1|max:'.Aprobacion::MAX_POR_PAGINA,
        ], [
            'cursor.string'  => 'El cursor no es válido',
            'limite.integer' => 'El límite debe estar entre 1 y '.Aprobacion::MAX_POR_PAGINA,
            'limite.min'     => 'El límite debe estar entre 1 y '.Aprobacion::MAX_POR_PAGINA,
            'limite.max'     => 'El límite debe estar entre 1 y '.Aprobacion::MAX_POR_PAGINA,
        ]);

        if($validator->fails()){
            return response()->json([
                "message" => $validator->errors()->first(),
            ], 422);
        }

        $modelAprobacion = new Aprobacion;
        $result = $modelAprobacion->getAprobacionesRevisadas($user->id, $validator->validated());

        if($result["val"]){
            return response()->json([
                "rendiciones" => $result["rendiciones"],
                "next_cursor" => $result["next_cursor"],
            ], 200);
        }else{
            return response()->json([
                "message" => $result["message"],
            ], $result["status"]);
        }
    }

    // una rendicion pendiente o ya revisada por el usuario
    public function getAprobacion(Request $request){

        $user = Auth::user();
        /** @var \App\Core\Models\Usuario $user */

        $validator = Validator::make($request->all(), [
            'id_rendicion' => 'required|integer',
        ], [
            'id_rendicion.required' => 'Debe indicar la rendición',
            'id_rendicion.integer'  => 'La rendición indicada no es válida',
        ]);

        if($validator->fails()){
            return response()->json([
                "message" => $validator->errors()->first(),
            ], 422);
        }

        $modelAprobacion = new Aprobacion;
        $result = $modelAprobacion->getAprobacion($user->id, (int) $request->input('id_rendicion'));

        if($result["val"]){
            return response()->json([
                "rendicion" => $result["rendicion"],
            ], 200);
        }else{
            return response()->json([
                "message" => $result["message"],
            ], $result["status"]);
        }
    }

    // comprobante de un gasto de una rendicion que el usuario aprueba o reviso; solo lectura
    public function getComprobanteAprobacion(Request $request){

        $user = Auth::user();
        /** @var \App\Core\Models\Usuario $user */

        $validator = Validator::make($request->all(), [
            'id_gasto' => 'required|integer',
        ], [
            'id_gasto.required' => 'Debe indicar el gasto',
            'id_gasto.integer'  => 'El gasto indicado no es válido',
        ]);

        if($validator->fails()){
            return response()->json([
                "success" => false,
                "message" => $validator->errors()->first(),
            ], 422);
        }

        $modelAprobacion = new Aprobacion;
        $result = $modelAprobacion->getComprobanteAprobacion($user->id, (int) $request->input('id_gasto'));

        if($result["val"]){
            return response()->json([
                "success" => true,
                "comprobante" => $result["comprobante"],
            ], 200);
        }else{
            return response()->json([
                "success" => false,
                "message" => $result["message"],
            ], $result["status"]);
        }
    }

    // aprueba una rendicion enviada de la que el usuario es hoy el aprobador del nivel actual
    public function aprobarRendicion(Request $request){

        $user = Auth::user();
        /** @var \App\Core\Models\Usuario $user */

        $validator = Validator::make($request->all(), [
            'id_rendicion' => 'required|integer',
        ], [
            'id_rendicion.required' => 'Debe indicar la rendición',
            'id_rendicion.integer'  => 'La rendición indicada no es válida',
        ]);

        if($validator->fails()){
            return response()->json([
                "success" => false,
                "message" => $validator->errors()->first(),
            ], 422);
        }

        $modelAprobacion = new Aprobacion;
        $result = $modelAprobacion->aprobarRendicion($user->id, $validator->validated());

        if($result["val"]){
            return response()->json([
                "success" => true,
                "message" => "Rendición aprobada",
                "rendicion" => $result["rendicion"],
            ], 200);
        }else{
            return response()->json([
                "success" => false,
                "message" => $result["message"],
            ], $result["status"]);
        }
    }

    // rechaza una rendicion enviada de la que el usuario es hoy el aprobador del nivel actual
    public function rechazarRendicion(Request $request){

        $user = Auth::user();
        /** @var \App\Core\Models\Usuario $user */

        $validator = Validator::make($request->all(), [
            'id_rendicion'   => 'required|integer',
            'motivo_rechazo' => 'required|string|max:500',
        ], [
            'id_rendicion.required'   => 'Debe indicar la rendición',
            'id_rendicion.integer'    => 'La rendición indicada no es válida',
            'motivo_rechazo.required' => 'Ingresa el motivo del rechazo',
            'motivo_rechazo.string'   => 'El motivo del rechazo no es válido',
            'motivo_rechazo.max'      => 'El motivo del rechazo no puede superar los 500 caracteres',
        ]);

        if($validator->fails()){
            return response()->json([
                "success" => false,
                "message" => $validator->errors()->first(),
            ], 422);
        }

        $modelAprobacion = new Aprobacion;
        $result = $modelAprobacion->rechazarRendicion($user->id, $validator->validated());

        if($result["val"]){
            return response()->json([
                "success" => true,
                "message" => "Rendición rechazada",
                "rendicion" => $result["rendicion"],
            ], 200);
        }else{
            return response()->json([
                "success" => false,
                "message" => $result["message"],
            ], $result["status"]);
        }
    }

}
