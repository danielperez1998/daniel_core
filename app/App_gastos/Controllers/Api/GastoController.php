<?php

namespace App\App_gastos\Controllers\Api;

use Illuminate\Http\Request;
use App\App_gastos\Models\Gasto;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class GastoController
{
    const COMPROBANTE_MAX_BYTES  = 2097152; // 2 MB
    const COMPROBANTE_MAX_BASE64 = 2796204; // ceil(2 MB / 3) * 4

    public function getGastos(Request $request){

        $user = Auth::user();
        /** @var \App\Core\Models\Usuario $user */

        $modelGasto = new Gasto;
        $result = $modelGasto->getGastos($user->id);

        if($result["val"]){
            return response()->json([
                "activos" => $result["activos"],
            ], 200);
        }else{
            return response()->json([
                "message" => $result["message"],
            ], 409);
        }
    }

    // historial de gastos pagados paginado por cursor (scroll infinito)
    public function getGastosPagados(Request $request){

        $user = Auth::user();
        /** @var \App\Core\Models\Usuario $user */

        $validator = Validator::make($request->all(), [
            'cursor' => 'nullable|string',
            'limite' => 'nullable|integer|min:1|max:'.Gasto::MAX_POR_PAGINA,
        ], [
            'cursor.string'  => 'El cursor no es válido',
            'limite.integer' => 'El límite debe estar entre 1 y '.Gasto::MAX_POR_PAGINA,
            'limite.min'     => 'El límite debe estar entre 1 y '.Gasto::MAX_POR_PAGINA,
            'limite.max'     => 'El límite debe estar entre 1 y '.Gasto::MAX_POR_PAGINA,
        ]);

        if($validator->fails()){
            return response()->json([
                "message" => $validator->errors()->first(),
            ], 422);
        }

        $modelGasto = new Gasto;
        $result = $modelGasto->getGastosPagados($user->id, $validator->validated());

        if($result["val"]){
            return response()->json([
                "gastos" => $result["gastos"],
                "next_cursor" => $result["next_cursor"],
            ], 200);
        }else{
            return response()->json([
                "message" => $result["message"],
            ], $result["status"]);
        }
    }

    // un gasto del usuario en cualquier estado
    public function getGasto(Request $request){

        $user = Auth::user();
        /** @var \App\Core\Models\Usuario $user */

        $validator = $this->validarIdGasto($request);

        if($validator->fails()){
            return response()->json([
                "message" => $validator->errors()->first(),
            ], 422);
        }

        $modelGasto = new Gasto;
        $result = $modelGasto->getGasto($user->id, (int) $request->input('id_gasto'));

        if($result["val"]){
            return response()->json([
                "gasto" => $result["gasto"],
            ], 200);
        }else{
            return response()->json([
                "message" => $result["message"],
            ], $result["status"]);
        }
    }

    public function crearGastoMonto(Request $request){

        $user = Auth::user();
        /** @var \App\Core\Models\Usuario $user */

        [$reglas, $mensajes] = $this->reglasMonto(true);

        $validator = Validator::make(
            $request->all(),
            $this->reglasRendidor() + $reglas,
            $this->mensajesRendidor() + $mensajes
        );

        if($validator->fails()){
            return response()->json([
                "success" => false,
                "message" => $validator->errors()->first(),
            ], 422);
        }

        $modelGasto = new Gasto;
        $result = $modelGasto->crearGastoMonto($user->id, $validator->validated());

        if($result["val"]){
            return response()->json([
                "success" => true,
                "gasto" => $result["gasto"],
            ], 200);
        }else{
            return response()->json([
                "success" => false,
                "message" => $result["message"],
            ], $result["status"]);
        }
    }

    public function crearGastoDistancia(Request $request){

        $user = Auth::user();
        /** @var \App\Core\Models\Usuario $user */

        [$reglas, $mensajes] = $this->reglasDistancia();

        $validator = Validator::make(
            $request->all(),
            $this->reglasRendidor() + $reglas,
            $this->mensajesRendidor() + $mensajes
        );

        if($validator->fails()){
            return response()->json([
                "success" => false,
                "message" => $validator->errors()->first(),
            ], 422);
        }

        $modelGasto = new Gasto;
        $result = $modelGasto->crearGastoDistancia($user->id, $validator->validated());

        if($result["val"]){
            return response()->json([
                "success" => true,
                "gasto" => $result["gasto"],
            ], 200);
        }else{
            return response()->json([
                "success" => false,
                "message" => $result["message"],
            ], $result["status"]);
        }
    }

    public function getComprobante(Request $request){

        $user = Auth::user();
        /** @var \App\Core\Models\Usuario $user */

        $validator = $this->validarIdGasto($request);

        if($validator->fails()){
            return response()->json([
                "success" => false,
                "message" => $validator->errors()->first(),
            ], 422);
        }

        $modelGasto = new Gasto;
        $result = $modelGasto->getComprobante($user->id, (int) $request->input('id_gasto'));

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

    // el tipo del gasto (monto o distancia) no cambia: se toma del gasto guardado y se validan los campos de ese tipo
    // fk_rendidor, fk_tipo_gasto, fk_rendicion y estado no estan en las reglas, asi que si vienen se ignoran
    public function editarGasto(Request $request){

        $user = Auth::user();
        /** @var \App\Core\Models\Usuario $user */

        $validator = $this->validarIdGasto($request);

        if($validator->fails()){
            return response()->json([
                "success" => false,
                "message" => $validator->errors()->first(),
            ], 422);
        }

        $idGasto = (int) $request->input('id_gasto');

        $modelGasto = new Gasto;
        $tipo = $modelGasto->getTipoGasto($user->id, $idGasto);

        if(!$tipo["val"]){
            return response()->json([
                "success" => false,
                "message" => $tipo["message"],
            ], $tipo["status"]);
        }

        // en la edicion el comprobante es opcional: si no viene o viene null se mantiene la foto actual
        [$reglas, $mensajes] = $tipo["tipo"] == Gasto::TIPO_GASTO_MONTO
            ? $this->reglasMonto(false)
            : $this->reglasDistancia();

        $validator = Validator::make($request->all(), $reglas, $mensajes);

        if($validator->fails()){
            return response()->json([
                "success" => false,
                "message" => $validator->errors()->first(),
            ], 422);
        }

        $result = $modelGasto->editarGasto($user->id, $idGasto, $validator->validated());

        if($result["val"]){
            return response()->json([
                "success" => true,
                "gasto" => $result["gasto"],
            ], 200);
        }else{
            return response()->json([
                "success" => false,
                "message" => $result["message"],
            ], $result["status"]);
        }
    }

    public function eliminarGasto(Request $request){

        $user = Auth::user();
        /** @var \App\Core\Models\Usuario $user */

        $validator = $this->validarIdGasto($request);

        if($validator->fails()){
            return response()->json([
                "success" => false,
                "message" => $validator->errors()->first(),
            ], 422);
        }

        $modelGasto = new Gasto;
        $result = $modelGasto->eliminarGasto($user->id, (int) $request->input('id_gasto'));

        if($result["val"]){
            return response()->json([
                "success" => true,
                "id_gasto" => $result["id_gasto"],
            ], 200);
        }else{
            return response()->json([
                "success" => false,
                "message" => $result["message"],
            ], $result["status"]);
        }
    }

    private function validarIdGasto(Request $request){
        return Validator::make($request->all(), [
            'id_gasto' => 'required|integer',
        ], [
            'id_gasto.required' => 'Debe indicar el gasto',
            'id_gasto.integer'  => 'El gasto indicado no es válido',
        ]);
    }

    // solo al crear: al editar la politica no cambia
    private function reglasRendidor(){
        return [
            'fk_rendidor' => 'required|integer',
        ];
    }

    private function mensajesRendidor(){
        return [
            'fk_rendidor.required' => 'Debe seleccionar una política',
            'fk_rendidor.integer'  => 'La política seleccionada no es válida',
        ];
    }

    // reglas de formato de un gasto de monto; retorna [reglas, mensajes]
    // $comprobanteRequerido: true al crear; al editar es opcional
    private function reglasMonto($comprobanteRequerido){

        $reglas = [
            'fk_cuenta'     => 'required|integer',
            'fk_empresa'    => 'required|integer',
            'fk_moneda'     => 'required|integer',
            'fk_tipo_documento' => 'required|integer|in:'.Gasto::TIPO_DOC_BOLETA.','.Gasto::TIPO_DOC_FACTURA.','.Gasto::TIPO_DOC_RECIBO,
            'fecha_gasto'   => 'required|date_format:Y-m-d|before_or_equal:today',
            'monto'         => 'required|numeric|gt:0|max:99999999.99',
            'proveedor'     => 'nullable|string|max:255',
            'descripcion'   => 'nullable|string|max:255',
            // base64 puro de un jpeg (sin prefijo data:); max = largo base64 de 2 MB
            'comprobante'   => [
                'bail', $comprobanteRequerido ? 'required' : 'nullable', 'string', 'max:'.self::COMPROBANTE_MAX_BASE64,
                function ($attribute, $value, $fail) {
                    $bin = base64_decode($value, true);
                    if ($bin === false || $bin === '') {
                        $fail('El comprobante no es válido');
                        return;
                    }
                    if (strlen($bin) > self::COMPROBANTE_MAX_BYTES) {
                        $fail('El comprobante no puede superar los 2 MB');
                        return;
                    }
                    // firma de archivo jpeg: FF D8 FF
                    if (substr($bin, 0, 3) !== "\xFF\xD8\xFF") {
                        $fail('El comprobante debe ser una imagen JPEG');
                    }
                },
            ],
        ];

        $mensajes = [
            'fk_cuenta.required'          => 'Debe seleccionar una cuenta',
            'fk_cuenta.integer'           => 'La cuenta seleccionada no es válida',
            'fk_empresa.required'         => 'Debe seleccionar una empresa',
            'fk_empresa.integer'          => 'La empresa seleccionada no es válida',
            'comprobante.required'        => 'Debe adjuntar el comprobante',
            'comprobante.string'          => 'El comprobante no es válido',
            'comprobante.max'             => 'El comprobante no puede superar los 2 MB',
            'fk_moneda.required'          => 'Debe seleccionar una moneda',
            'fk_moneda.integer'           => 'La moneda seleccionada no es válida',
            'fk_tipo_documento.required'  => 'Debe seleccionar el tipo de documento',
            'fk_tipo_documento.integer'   => 'El tipo de documento seleccionado no es válido',
            'fk_tipo_documento.in'        => 'El tipo de documento seleccionado no es válido',
            'fecha_gasto.required'        => 'Debe indicar la fecha del gasto',
            'fecha_gasto.date_format'     => 'La fecha del gasto no es válida',
            'fecha_gasto.before_or_equal' => 'La fecha del gasto no puede ser posterior a hoy',
            'monto.required'              => 'Debe indicar el monto',
            'monto.numeric'               => 'El monto no es válido',
            'monto.gt'                    => 'El monto debe ser mayor que 0',
            'monto.max'                   => 'El monto excede el máximo permitido',
            'proveedor.string'            => 'El proveedor no es válido',
            'proveedor.max'               => 'El proveedor no puede superar los 255 caracteres',
            'descripcion.string'          => 'La descripción no es válida',
            'descripcion.max'             => 'La descripción no puede superar los 255 caracteres',
        ];

        return [$reglas, $mensajes];
    }

    // reglas de formato de un gasto de distancia; retorna [reglas, mensajes]
    private function reglasDistancia(){

        $reglas = [
            'fk_cuenta'     => 'required|integer',
            'fk_empresa'    => 'required|integer',
            'kilometros'    => 'required|numeric|gt:0|decimal:0,2|max:99999999.99',
            'fecha_gasto'   => 'required|date_format:Y-m-d|before_or_equal:today',
            'origen'        => 'required|string|max:255',
            'destino'       => 'required|string|max:255',
            'descripcion'   => 'nullable|string|max:255',
        ];

        $mensajes = [
            'fk_cuenta.required'          => 'Debe seleccionar una cuenta',
            'fk_cuenta.integer'           => 'La cuenta seleccionada no es válida',
            'fk_empresa.required'         => 'Debe seleccionar una empresa',
            'fk_empresa.integer'          => 'La empresa seleccionada no es válida',
            'kilometros.required'         => 'Debe indicar los kilómetros',
            'kilometros.numeric'          => 'Los kilómetros no son válidos',
            'kilometros.decimal'          => 'Los kilómetros no son válidos',
            'kilometros.gt'               => 'Los kilómetros deben ser mayores que 0',
            'kilometros.max'              => 'Los kilómetros exceden el máximo permitido',
            'fecha_gasto.required'        => 'Debe indicar la fecha del gasto',
            'fecha_gasto.date_format'     => 'La fecha del gasto no es válida',
            'fecha_gasto.before_or_equal' => 'La fecha del gasto no puede ser posterior a hoy',
            'origen.required'             => 'Debe indicar el origen',
            'origen.string'               => 'El origen no es válido',
            'origen.max'                  => 'El origen no puede superar los 255 caracteres',
            'destino.required'            => 'Debe indicar el destino',
            'destino.string'              => 'El destino no es válido',
            'destino.max'                 => 'El destino no puede superar los 255 caracteres',
            'descripcion.string'          => 'La descripción no es válida',
            'descripcion.max'             => 'La descripción no puede superar los 255 caracteres',
        ];

        return [$reglas, $mensajes];
    }

}
