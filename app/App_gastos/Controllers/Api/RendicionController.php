<?php

namespace App\App_gastos\Controllers\Api;

use Illuminate\Http\Request;
use App\App_gastos\Models\Rendicion;
use App\App_gastos\Models\NotificacionGasto;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;

class RendicionController
{
    const MAX_GASTOS_POR_RENDICION = 500;

    public function getRendiciones(Request $request){

        $user = Auth::user();
        /** @var \App\Core\Models\Usuario $user */

        $modelRendicion = new Rendicion;
        $result = $modelRendicion->getRendiciones($user->id);

        if($result["val"]){
            return response()->json([
                "activas" => $result["activas"],
            ], 200);
        }else{
            return response()->json([
                "message" => $result["message"],
            ], 409);
        }
    }

    // historial de rendiciones pagadas paginado por cursor (scroll infinito)
    public function getRendicionesPagadas(Request $request){

        $user = Auth::user();
        /** @var \App\Core\Models\Usuario $user */

        $validator = Validator::make($request->all(), [
            'cursor' => 'nullable|string',
            'limite' => 'nullable|integer|min:1|max:'.Rendicion::MAX_POR_PAGINA,
        ], [
            'cursor.string'  => 'El cursor no es válido',
            'limite.integer' => 'El límite debe estar entre 1 y '.Rendicion::MAX_POR_PAGINA,
            'limite.min'     => 'El límite debe estar entre 1 y '.Rendicion::MAX_POR_PAGINA,
            'limite.max'     => 'El límite debe estar entre 1 y '.Rendicion::MAX_POR_PAGINA,
        ]);

        if($validator->fails()){
            return response()->json([
                "message" => $validator->errors()->first(),
            ], 422);
        }

        $modelRendicion = new Rendicion;
        $result = $modelRendicion->getRendicionesPagadas($user->id, $validator->validated());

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

    // una rendicion del usuario en cualquier estado
    public function getRendicion(Request $request){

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

        $modelRendicion = new Rendicion;
        $result = $modelRendicion->getRendicion($user->id, (int) $request->input('id_rendicion'));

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

    public function crearRendicion(Request $request){

        $user = Auth::user();
        /** @var \App\Core\Models\Usuario $user */

        $validator = Validator::make($request->all(), [
            'fk_rendidor' => 'required|integer',
            'gastos'      => 'required|array|min:1|max:'.self::MAX_GASTOS_POR_RENDICION,
            'gastos.*'    => 'required|integer|distinct',
        ], [
            'fk_rendidor.required' => 'Debe indicar la política',
            'fk_rendidor.integer'  => 'La política seleccionada no es válida',
            'gastos.required'      => 'Debe seleccionar al menos un gasto',
            'gastos.array'         => 'Los gastos seleccionados no son válidos',
            'gastos.min'           => 'Debe seleccionar al menos un gasto',
            'gastos.max'           => 'No puede seleccionar más de '.self::MAX_GASTOS_POR_RENDICION.' gastos',
            'gastos.*.required'    => 'Los gastos seleccionados no son válidos',
            'gastos.*.integer'     => 'Los gastos seleccionados no son válidos',
            'gastos.*.distinct'    => 'Hay gastos repetidos en la selección',
        ]);

        if($validator->fails()){
            return response()->json([
                "success" => false,
                "message" => $validator->errors()->first(),
            ], 422);
        }

        $modelRendicion = new Rendicion;
        $result = $modelRendicion->crearRendicion($user->id, $validator->validated());

        if($result["val"]){
            return response()->json([
                "success" => true,
                "rendicion" => $result["rendicion"],
            ], 200);
        }else{
            return response()->json([
                "success" => false,
                "message" => $result["message"],
            ], $result["status"]);
        }
    }

    public function quitarGastoRendicion(Request $request){

        $user = Auth::user();
        /** @var \App\Core\Models\Usuario $user */

        $validator = Validator::make($request->all(), [
            'id_rendicion' => 'required|integer',
            'id_gasto'     => 'required|integer',
        ], [
            'id_rendicion.required' => 'Debe indicar la rendición',
            'id_rendicion.integer'  => 'La rendición indicada no es válida',
            'id_gasto.required'     => 'Debe indicar el gasto',
            'id_gasto.integer'      => 'El gasto indicado no es válido',
        ]);

        if($validator->fails()){
            return response()->json([
                "success" => false,
                "message" => $validator->errors()->first(),
            ], 422);
        }

        $modelRendicion = new Rendicion;
        $result = $modelRendicion->quitarGastoRendicion($user->id, $validator->validated());

        if($result["val"]){
            return response()->json([
                "success" => true,
                "rendicion" => $result["rendicion"],
            ], 200);
        }else{
            return response()->json([
                "success" => false,
                "message" => $result["message"],
            ], $result["status"]);
        }
    }

    public function agregarGastosRendicion(Request $request){

        $user = Auth::user();
        /** @var \App\Core\Models\Usuario $user */

        $validator = Validator::make($request->all(), [
            'id_rendicion' => 'required|integer',
            'gastos'       => 'required|array|min:1',
            'gastos.*'     => 'required|integer|distinct',
        ], [
            'id_rendicion.required' => 'Debe indicar la rendición',
            'id_rendicion.integer'  => 'La rendición indicada no es válida',
            'gastos.required'       => 'Debe seleccionar al menos un gasto',
            'gastos.array'          => 'Los gastos seleccionados no son válidos',
            'gastos.min'            => 'Debe seleccionar al menos un gasto',
            'gastos.*.required'     => 'Los gastos seleccionados no son válidos',
            'gastos.*.integer'      => 'Los gastos seleccionados no son válidos',
            'gastos.*.distinct'     => 'Hay gastos repetidos en la selección',
        ]);

        if($validator->fails()){
            return response()->json([
                "success" => false,
                "message" => $validator->errors()->first(),
            ], 422);
        }

        $modelRendicion = new Rendicion;
        $result = $modelRendicion->agregarGastosRendicion($user->id, $validator->validated());

        if($result["val"]){
            return response()->json([
                "success" => true,
                "rendicion" => $result["rendicion"],
            ], 200);
        }else{
            return response()->json([
                "success" => false,
                "message" => $result["message"],
            ], $result["status"]);
        }
    }

    public function enviarRendicion(Request $request){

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

        $modelRendicion = new Rendicion;
        $result = $modelRendicion->enviarRendicion($user->id, $validator->validated());

        if($result["val"]){
            return response()->json([
                "success" => true,
                "rendicion" => $result["rendicion"],
            ], 200);
        }else{
            return response()->json([
                "success" => false,
                "message" => $result["message"],
            ], $result["status"]);
        }
    }

    public function corregirRendicion(Request $request){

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

        $modelRendicion = new Rendicion;
        $result = $modelRendicion->corregirRendicion($user->id, $validator->validated());

        if($result["val"]){
            return response()->json([
                "success" => true,
                "rendicion" => $result["rendicion"],
            ], 200);
        }else{
            return response()->json([
                "success" => false,
                "message" => $result["message"],
            ], $result["status"]);
        }
    }

    public function eliminarRendicion(Request $request){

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

        $modelRendicion = new Rendicion;
        $result = $modelRendicion->eliminarRendicion($user->id, $validator->validated());

        if($result["val"]){
            return response()->json([
                "success" => true,
                "id_rendicion" => $result["id_rendicion"],
            ], 200);
        }else{
            return response()->json([
                "success" => false,
                "message" => $result["message"],
            ], $result["status"]);
        }
    }

    public function editarDescripcionRendicion(Request $request){

        $user = Auth::user();
        /** @var \App\Core\Models\Usuario $user */

        $validator = Validator::make($request->all(), [
            'id_rendicion' => 'required|integer',
            'descripcion'  => 'nullable|string|max:255',
        ], [
            'id_rendicion.required' => 'Debe indicar la rendición',
            'id_rendicion.integer'  => 'La rendición indicada no es válida',
            'descripcion.string'    => 'La descripción no es válida',
            'descripcion.max'       => 'La descripción no puede superar 255 caracteres',
        ]);

        if($validator->fails()){
            return response()->json([
                "success" => false,
                "message" => $validator->errors()->first(),
            ], 422);
        }

        $modelRendicion = new Rendicion;
        $result = $modelRendicion->editarDescripcionRendicion($user->id, $validator->validated());

        if($result["val"]){
            return response()->json([
                "success" => true,
                "rendicion" => $result["rendicion"],
            ], 200);
        }else{
            return response()->json([
                "success" => false,
                "message" => $result["message"],
            ], $result["status"]);
        }
    }

    // easter egg: re-notifica al aprobador al que le toca; siempre 200
    // limite: 1 vez cada 10 minutos por usuario
    public function recordarAprobador(Request $request){

        $key = 'recordar-aprobador:' . Auth::id();

        if (!RateLimiter::tooManyAttempts($key, 1)) {
            RateLimiter::hit($key, 600);
            (new NotificacionGasto)->recordarAprobador((int) $request->input('id_rendicion'));
        }

        return response()->json(["success" => true], 200);
    }

}
