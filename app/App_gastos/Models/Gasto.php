<?php

namespace App\App_gastos\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

use App\App_gastos\Service\CursorService;

class Gasto extends Model
{
    const ESTADO_GASTO_SIN_RENDIR   = 'sin_rendir';
    const ESTADO_GASTO_EN_RENDICION = 'en_rendicion';
    const ESTADO_GASTO_PAGADO       = 'pagado';

    const TIPO_GASTO_MONTO     = 1;
    const TIPO_GASTO_DISTANCIA = 2;

    // ids de rediciones.tipo_documento; solo los gastos de monto llevan tipo de documento
    const TIPO_DOC_BOLETA  = 1;
    const TIPO_DOC_FACTURA = 2;
    const TIPO_DOC_RECIBO  = 3;

    // ids de rediciones.moneda (tabla sincronizada de gesvaldivieso)
    const MONEDA_CLP = 9001;
    const MONEDA_USD = 9002;

    const MONTO_MAXIMO = 99999999.99; // numeric(10, 2)

    // tamano maximo de pagina del historial (getGastosPagados)
    const MAX_POR_PAGINA = 20;

    // $fk_uss es el id de user_system_core
    // activos: sin rendir y en rendicion; los pagados van en getGastosPagados
    public function getGastos($fk_uss){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "activos" => [],
        ];

        try {
            $conn = DB::connection("pgsql");

            $activos = $this->queryGastos($conn, $fk_uss)
                ->whereIn('g.estado', [self::ESTADO_GASTO_SIN_RENDIR, self::ESTADO_GASTO_EN_RENDICION])
                ->get();

            $dataReturn["activos"] = $activos->map(fn ($g) => $this->formatGasto($g))->values()->all();
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('getGastos: '.$e->getMessage());
            $dataReturn["message"] = "No fue posible obtener los gastos";
        }

        return $dataReturn;
    }

    // $fk_uss es el id de user_system_core
    // $datos ya viene validado en formato por el controlador (cursor y limite opcionales)
    // historial de gastos pagados paginado por cursor (scroll infinito); orden fecha_gasto desc, id desc
    // next_cursor es null si no hay mas paginas
    public function getGastosPagados($fk_uss, $datos){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "status" => 422,
            "gastos" => [],
            "next_cursor" => null,
        ];

        try {
            $limite = (int) ($datos['limite'] ?? self::MAX_POR_PAGINA);

            $cursor = null;
            if (!empty($datos['cursor'])) {
                $cursor = CursorService::decode($datos['cursor']);
                if ($cursor === null) {
                    $dataReturn["message"] = "El cursor no es válido";
                    return $dataReturn;
                }
            }

            $conn = DB::connection("pgsql");

            $query = $this->queryGastos($conn, $fk_uss)
                ->where('g.estado', self::ESTADO_GASTO_PAGADO);

            if ($cursor !== null) {
                $query->whereRaw('(g.fecha_gasto, g.id) < (?::date, ?)', [$cursor['f'], $cursor['id']]);
            }

            // se pide una fila de mas para saber si hay otra pagina
            $filas = $query->limit($limite + 1)->get();
            $hayMas = $filas->count() > $limite;
            $filas = $filas->take($limite);

            if ($hayMas) {
                $ultimo = $filas->last();
                $dataReturn["next_cursor"] = CursorService::encode($ultimo->fecha_gasto, $ultimo->id);
            }

            $dataReturn["gastos"] = $filas->map(fn ($g) => $this->formatGasto($g))->values()->all();
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('getGastosPagados: '.$e->getMessage());
            $dataReturn["status"] = 500;
            $dataReturn["message"] = "No fue posible obtener los gastos pagados";
        }

        return $dataReturn;
    }

    // $fk_uss es el id de user_system_core
    // un gasto del usuario en cualquier estado, con el mismo formato que getGastos
    // 404 si no existe o no es del usuario
    public function getGasto($fk_uss, $idGasto){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "status" => 404,
            "gasto" => null,
        ];

        try {
            $conn = DB::connection("pgsql");

            $gasto = $this->queryGastos($conn, $fk_uss)
                ->where('g.id', $idGasto)
                ->first();

            if (!$gasto) {
                $dataReturn["message"] = "El gasto no está disponible";
                return $dataReturn;
            }

            $dataReturn["gasto"] = $this->formatGasto($gasto);
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('getGasto: '.$e->getMessage());
            $dataReturn["status"] = 500;
            $dataReturn["message"] = "No fue posible obtener el gasto";
        }

        return $dataReturn;
    }

    // $fk_uss es el id de user_system_core
    // $datos ya viene validado en formato por el controlador; aqui se validan las reglas de negocio
    public function crearGastoMonto($fk_uss, $datos){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "status" => 422,
            "gasto" => null,
        ];

        try {
            $conn = DB::connection("pgsql");

            $validacion = $this->validarCondicionesPolitica(
                $conn, $fk_uss, $datos,
                self::TIPO_GASTO_MONTO,
                "La política seleccionada no permite gastos por monto"
            );

            if ($validacion["message"] !== "") {
                $dataReturn["message"] = $validacion["message"];
                return $dataReturn;
            }

            $rendidor = $validacion["rendidor"];

            $monedaValida = $conn->table('rediciones.moneda')
                ->where('id', $datos['fk_moneda'])
                ->exists();

            if (!$monedaValida) {
                $dataReturn["message"] = "La moneda seleccionada no es válida";
                return $dataReturn;
            }

            // gasto y comprobante en la misma transaccion: si falla uno no queda el otro
            $id = $conn->transaction(function () use ($conn, $rendidor, $datos) {

                $fecha = now();

                $id = $conn->table('rediciones.gasto')->insertGetId([
                    'fk_rendidor'   => $rendidor->id,
                    'fk_tipo_gasto' => self::TIPO_GASTO_MONTO,
                    'fk_tipo_documento' => $datos['fk_tipo_documento'],
                    'fk_cuenta'     => $datos['fk_cuenta'],
                    'fk_empresa'    => $datos['fk_empresa'],
                    'fk_moneda'     => $datos['fk_moneda'],
                    'fecha_gasto'   => $datos['fecha_gasto'],
                    'monto'         => $datos['monto'],
                    'proveedor'     => $this->textoOpcional($datos['proveedor'] ?? null),
                    'descripcion'   => $this->textoOpcional($datos['descripcion'] ?? null),
                    'estado'        => self::ESTADO_GASTO_SIN_RENDIR,
                    'fecha'         => $fecha,
                ]);

                // el comprobante llega en base64 (ya validado como jpeg <= 2 MB en el controlador);
                // postgres lo convierte a bytes con decode() para no enviar binario crudo por PDO
                $conn->insert(
                    "insert into rediciones.comprobante (fk_gasto, img, fecha) values (?, decode(?, 'base64'), ?)",
                    [$id, $datos['comprobante'], $fecha]
                );

                return $id;
            });

            $gasto = $this->queryGastos($conn, $fk_uss)
                ->where('g.id', $id)
                ->first();

            $dataReturn["gasto"] = $this->formatGasto($gasto);
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('crearGastoMonto: '.$e->getMessage());
            $dataReturn["status"] = 500;
            $dataReturn["message"] = "No fue posible crear el gasto";
        }

        return $dataReturn;
    }

    // $fk_uss es el id de user_system_core
    // $datos ya viene validado en formato por el controlador; aqui se validan las reglas de negocio
    // moneda, tarifa y monto los resuelve el servidor: siempre CLP, monto = kilometros * valor_km redondeado a 0
    public function crearGastoDistancia($fk_uss, $datos){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "status" => 422,
            "gasto" => null,
        ];

        try {
            $conn = DB::connection("pgsql");

            $validacion = $this->validarCondicionesPolitica(
                $conn, $fk_uss, $datos,
                self::TIPO_GASTO_DISTANCIA,
                "El tipo de gasto no está permitido para la política seleccionada"
            );

            if ($validacion["message"] !== "") {
                $dataReturn["message"] = $validacion["message"];
                return $dataReturn;
            }

            $rendidor = $validacion["rendidor"];

            $tarifa = $this->getTarifaKmActiva($conn);

            if (!$tarifa) {
                $dataReturn["message"] = "No hay una tarifa por kilómetro activa";
                return $dataReturn;
            }

            // kilometros y valor_km tienen 2 decimales: el producto es exacto a 4 decimales,
            // se redondea primero a 4 para eliminar ruido de punto flotante y luego a 0 (CLP)
            $monto = round(round((float) $datos['kilometros'] * (float) $tarifa->valor_km, 4), 0);

            if ($monto > self::MONTO_MAXIMO) {
                $dataReturn["message"] = "El monto calculado excede el máximo permitido";
                return $dataReturn;
            }

            $id = $conn->table('rediciones.gasto')->insertGetId([
                'fk_rendidor'         => $rendidor->id,
                'fk_tipo_gasto'       => self::TIPO_GASTO_DISTANCIA,
                'fk_cuenta'           => $datos['fk_cuenta'],
                'fk_empresa'          => $datos['fk_empresa'],
                'fk_moneda'           => self::MONEDA_CLP,
                'fk_tarifa_kilometro' => $tarifa->id,
                'fecha_gasto'         => $datos['fecha_gasto'],
                'kilometros'          => $datos['kilometros'],
                'monto'               => $monto,
                'origen'              => trim($datos['origen']),
                'destino'             => trim($datos['destino']),
                'proveedor'           => null,
                'descripcion'         => $this->textoOpcional($datos['descripcion'] ?? null),
                'estado'              => self::ESTADO_GASTO_SIN_RENDIR,
                'fecha'               => now(),
            ]);

            $gasto = $this->queryGastos($conn, $fk_uss)
                ->where('g.id', $id)
                ->first();

            $dataReturn["gasto"] = $this->formatGasto($gasto);
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('crearGastoDistancia: '.$e->getMessage());
            $dataReturn["status"] = 500;
            $dataReturn["message"] = "No fue posible crear el gasto";
        }

        return $dataReturn;
    }

    // $fk_uss es el id de user_system_core
    // solo los gastos de monto tienen comprobante; si hubiera mas de una fila se entrega la mas reciente
    public function getComprobante($fk_uss, $idGasto){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "status" => 422,
            "comprobante" => null,
        ];

        try {
            $conn = DB::connection("pgsql");

            $gasto = $this->queryGastoUsuario($conn, $fk_uss, $idGasto)
                ->first(['g.id', 'g.fk_tipo_gasto']);

            if (!$gasto) {
                $dataReturn["message"] = "El gasto no está disponible";
                return $dataReturn;
            }

            $comprobante = $this->leerComprobante($conn, $gasto->id, $gasto->fk_tipo_gasto);

            if ($comprobante === null) {
                $dataReturn["message"] = "El gasto no tiene comprobante";
                return $dataReturn;
            }

            $dataReturn["comprobante"] = $comprobante;
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('getComprobante: '.$e->getMessage());
            $dataReturn["status"] = 500;
            $dataReturn["message"] = "No fue posible obtener el comprobante";
        }

        return $dataReturn;
    }

    // comprobante del gasto en base64, o null si no tiene; no valida a quien pertenece el gasto: quien la use debe restringirlo
    // solo los gastos de monto tienen comprobante; si hubiera mas de una fila se entrega la mas reciente
    public function leerComprobante($conn, $idGasto, $tipoGasto){

        if ($tipoGasto != self::TIPO_GASTO_MONTO) {
            return null;
        }

        $comprobante = $conn->table('rediciones.comprobante')
            ->where('fk_gasto', $idGasto)
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->first(['img']);

        if (!$comprobante) {
            return null;
        }

        // pdo_pgsql entrega bytea como stream; se codifica en php porque encode() de postgres
        // inserta saltos de linea cada 76 caracteres
        $img = is_resource($comprobante->img)
            ? stream_get_contents($comprobante->img)
            : $comprobante->img;

        return base64_encode($img);
    }

    // $fk_uss es el id de user_system_core
    // tipo del gasto guardado, para que el controlador valide los campos de ese tipo antes de editar
    public function getTipoGasto($fk_uss, $idGasto){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "status" => 422,
            "tipo" => null,
        ];

        try {
            $conn = DB::connection("pgsql");

            $gasto = $this->queryGastoUsuario($conn, $fk_uss, $idGasto)
                ->first(['g.fk_tipo_gasto']);

            if (!$gasto) {
                $dataReturn["message"] = "El gasto no está disponible";
                return $dataReturn;
            }

            $dataReturn["tipo"] = (int) $gasto->fk_tipo_gasto;
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('getTipoGasto: '.$e->getMessage());
            $dataReturn["status"] = 500;
            $dataReturn["message"] = "No fue posible editar el gasto";
        }

        return $dataReturn;
    }

    // $fk_uss es el id de user_system_core
    // $datos ya viene validado en formato por el controlador segun el tipo guardado; aqui se validan las reglas de negocio
    // reemplazo completo de los campos editables; fk_rendidor, fk_tipo_gasto, fk_rendicion y estado nunca cambian
    public function editarGasto($fk_uss, $idGasto, $datos){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "status" => 422,
            "gasto" => null,
        ];

        try {
            $conn = DB::connection("pgsql");

            // la transaccion retorna null si todo salio bien, o un string con el mensaje de error de negocio
            $error = $conn->transaction(function () use ($conn, $fk_uss, $idGasto, $datos) {

                // lectura sin bloqueo solo para conocer la rendicion: se bloquea primero la rendicion y
                // despues el gasto, en el mismo orden que el resto de las operaciones de rendicion (evita deadlocks)
                $previo = $this->queryGastoUsuario($conn, $fk_uss, $idGasto)
                    ->first(['g.fk_rendicion']);

                if (!$previo) {
                    return "El gasto no está disponible";
                }

                $rendicion = null;

                if ($previo->fk_rendicion !== null) {
                    // bloqueada para que no se envie desde otro dispositivo mientras se edita
                    $rendicion = $conn->table('rediciones.rendicion')
                        ->where('id', $previo->fk_rendicion)
                        ->lockForUpdate()
                        ->first(['id', 'estado']);
                }

                $gasto = $conn->table('rediciones.gasto')
                    ->where('id', $idGasto)
                    ->lockForUpdate()
                    ->first();

                if (!$gasto) {
                    return "El gasto no está disponible";
                }

                // si entre la lectura y el bloqueo el gasto se movio de rendicion, la rendicion bloqueada no es la suya
                if ($gasto->fk_rendicion != $previo->fk_rendicion) {
                    return "El gasto no se puede editar";
                }

                if ($gasto->estado === self::ESTADO_GASTO_PAGADO) {
                    return "El gasto no se puede editar";
                }

                if ($gasto->fk_rendicion !== null
                    && (!$rendicion || $rendicion->estado !== Rendicion::ESTADO_RENDICION_BORRADOR)) {
                    return "El gasto no se puede editar";
                }

                $esMonto = $gasto->fk_tipo_gasto == self::TIPO_GASTO_MONTO;

                // misma validacion de catalogo que al crear, con la politica guardada en el gasto
                $validacion = $this->validarCondicionesPolitica(
                    $conn, $fk_uss,
                    ['fk_rendidor' => $gasto->fk_rendidor] + $datos,
                    (int) $gasto->fk_tipo_gasto,
                    "El tipo de gasto ya no está habilitado en la política"
                );

                if ($validacion["message"] !== "") {
                    return $validacion["message"];
                }

                // gasto de distancia: la moneda sigue siendo CLP
                $fk_moneda = $esMonto ? (int) $datos['fk_moneda'] : (int) $gasto->fk_moneda;

                if ($esMonto) {
                    $monedaValida = $conn->table('rediciones.moneda')
                        ->where('id', $fk_moneda)
                        ->exists();

                    if (!$monedaValida) {
                        return "La moneda seleccionada no es válida";
                    }
                }

                // empresa y moneda las definen los gastos de la rendicion: todos deben compartirlas
                if ($gasto->fk_rendicion !== null
                    && ((int) $datos['fk_empresa'] !== (int) $gasto->fk_empresa
                        || $fk_moneda !== (int) $gasto->fk_moneda)) {
                    return "No se puede cambiar la empresa ni la moneda de un gasto en rendición";
                }

                if ($esMonto) {

                    $conn->table('rediciones.gasto')
                        ->where('id', $idGasto)
                        ->update([
                            'fk_tipo_documento' => $datos['fk_tipo_documento'],
                            'fk_cuenta'   => $datos['fk_cuenta'],
                            'fk_empresa'  => $datos['fk_empresa'],
                            'fk_moneda'   => $fk_moneda,
                            'fecha_gasto' => $datos['fecha_gasto'],
                            'monto'       => $datos['monto'],
                            'proveedor'   => $this->textoOpcional($datos['proveedor'] ?? null),
                            'descripcion' => $this->textoOpcional($datos['descripcion'] ?? null),
                        ]);

                    // comprobante nuevo: reemplaza la foto; queda siempre una sola fila por gasto
                    if (!empty($datos['comprobante'])) {
                        $conn->table('rediciones.comprobante')
                            ->where('fk_gasto', $idGasto)
                            ->delete();

                        $conn->insert(
                            "insert into rediciones.comprobante (fk_gasto, img, fecha) values (?, decode(?, 'base64'), ?)",
                            [$idGasto, $datos['comprobante'], now()]
                        );
                    }

                } else {

                    // se mantiene la tarifa del gasto (no la vigente) para que editar no cambie el valor del km
                    $tarifa = $conn->table('rediciones.tarifa_kilometro')
                        ->where('id', $gasto->fk_tarifa_kilometro)
                        ->first(['valor_km']);

                    if (!$tarifa) {
                        throw new \RuntimeException("gasto {$idGasto} sin tarifa por kilómetro");
                    }

                    // mismo calculo que al crear
                    $monto = round(round((float) $datos['kilometros'] * (float) $tarifa->valor_km, 4), 0);

                    if ($monto > self::MONTO_MAXIMO) {
                        return "El monto calculado excede el máximo permitido";
                    }

                    $conn->table('rediciones.gasto')
                        ->where('id', $idGasto)
                        ->update([
                            'fk_cuenta'   => $datos['fk_cuenta'],
                            'fk_empresa'  => $datos['fk_empresa'],
                            'fecha_gasto' => $datos['fecha_gasto'],
                            'kilometros'  => $datos['kilometros'],
                            'monto'       => $monto,
                            'origen'      => trim($datos['origen']),
                            'destino'     => trim($datos['destino']),
                            'descripcion' => $this->textoOpcional($datos['descripcion'] ?? null),
                        ]);
                }

                return null;
            });

            if (is_string($error)) {
                $dataReturn["message"] = $error;
                return $dataReturn;
            }

            $gasto = $this->queryGastos($conn, $fk_uss)
                ->where('g.id', $idGasto)
                ->first();

            $dataReturn["gasto"] = $this->formatGasto($gasto);
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('editarGasto: '.$e->getMessage());
            $dataReturn["status"] = 500;
            $dataReturn["message"] = "No fue posible editar el gasto";
        }

        return $dataReturn;
    }

    // $fk_uss es el id de user_system_core
    // elimina un gasto sin rendir con su comprobante; no valida la politica activa: es justamente
    // la salida para los gastos de una politica desactivada
    public function eliminarGasto($fk_uss, $idGasto){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "status" => 422,
            "id_gasto" => null,
        ];

        try {
            $conn = DB::connection("pgsql");

            $error = $conn->transaction(function () use ($conn, $fk_uss, $idGasto) {

                $gasto = $this->queryGastoUsuario($conn, $fk_uss, $idGasto)
                    ->lock('for update of g')
                    ->first(['g.id', 'g.estado', 'g.fk_rendicion']);

                if (!$gasto) {
                    return "El gasto no está disponible";
                }

                if ($gasto->estado !== self::ESTADO_GASTO_SIN_RENDIR || $gasto->fk_rendicion !== null) {
                    return "Solo se pueden eliminar gastos sin rendir";
                }

                // comprobante primero: la fk no tiene cascade
                $conn->table('rediciones.comprobante')
                    ->where('fk_gasto', $idGasto)
                    ->delete();

                $conn->table('rediciones.gasto')
                    ->where('id', $idGasto)
                    ->delete();

                return null;
            });

            if (is_string($error)) {
                $dataReturn["message"] = $error;
                return $dataReturn;
            }

            $dataReturn["id_gasto"] = $idGasto;
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('eliminarGasto: '.$e->getMessage());
            $dataReturn["status"] = 500;
            $dataReturn["message"] = "No fue posible eliminar el gasto";
        }

        return $dataReturn;
    }

    // gasto por id, solo si pertenece a alguna relacion rendidor_politica del usuario
    private function queryGastoUsuario($conn, $fk_uss, $idGasto){
        return $conn->table('rediciones.gasto as g')
            ->join('rediciones.rendidor_politica as rp', 'rp.id', '=', 'g.fk_rendidor')
            ->where('g.id', $idGasto)
            ->where('rp.fk_uss', $fk_uss);
    }

    // reglas comunes al crear o editar un gasto: rendidor del usuario activo con politica activa,
    // tipo de gasto habilitado, cuenta y empresa permitidas para la politica
    // retorna ["rendidor" => obj|null, "message" => ""] ; message distinto de "" indica error
    private function validarCondicionesPolitica($conn, $fk_uss, $datos, $fk_tipo_gasto, $mensajeTipoNoPermitido){

        $resultado = [
            "rendidor" => null,
            "message" => "",
        ];

        $rendidor = $conn->table('rediciones.rendidor_politica as rp')
            ->join('rediciones.politica as p', 'p.id', '=', 'rp.fk_politica')
            ->where('rp.id', $datos['fk_rendidor'])
            ->where('rp.fk_uss', $fk_uss)
            ->where('rp.activo', true)
            ->where('p.activa', true)
            ->first(['rp.id', 'rp.fk_politica']);

        if (!$rendidor) {
            $resultado["message"] = "La política seleccionada no está disponible";
            return $resultado;
        }

        $fk_politica = $rendidor->fk_politica;

        $tipoHabilitado = $conn->table('rediciones.politica_tipo_gasto')
            ->where('fk_politica', $fk_politica)
            ->where('fk_tipo_gasto', $fk_tipo_gasto)
            ->exists();

        if (!$tipoHabilitado) {
            $resultado["message"] = $mensajeTipoNoPermitido;
            return $resultado;
        }

        $cuentaValida = $conn->table('rediciones.politica_cuenta as pc')
            ->join('rediciones.cuenta_gasto as c', 'c.id', '=', 'pc.fk_cuenta_gasto')
            ->where('pc.fk_politica', $fk_politica)
            ->where('c.id', $datos['fk_cuenta'])
            ->where('c.activa', true)
            ->exists();

        if (!$cuentaValida) {
            $resultado["message"] = "La cuenta no está permitida para la política seleccionada";
            return $resultado;
        }

        $empresaValida = $conn->table('rediciones.politica_empresa as pe')
            ->join('rediciones.empresa as e', 'e.id', '=', 'pe.fk_empresa')
            ->where('pe.fk_politica', $fk_politica)
            ->where('e.id', $datos['fk_empresa'])
            ->where('e.activa', true)
            ->exists();

        if (!$empresaValida) {
            $resultado["message"] = "La empresa no está permitida para la política seleccionada";
            return $resultado;
        }

        $resultado["rendidor"] = $rendidor;
        return $resultado;
    }

    // tarifa vigente: la activa; si hubiera mas de una, la creada mas recientemente (mismo criterio que el catalogo)
    private function getTarifaKmActiva($conn){
        return $conn->table('rediciones.tarifa_kilometro')
            ->where('activa', true)
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->first(['id', 'valor_km']);
    }

    // texto vacio o solo espacios se guarda como null
    private function textoOpcional($valor){
        if ($valor === null) {
            return null;
        }
        $valor = trim($valor);
        return $valor === '' ? null : $valor;
    }

    // base comun de ambas consultas: gastos de todas las relaciones rendidor_politica del usuario
    // publico: tambien lo usa Rendicion para entregar los gastos con el mismo formato
    public function queryGastos($conn, $fk_uss){

        return $this->queryGastosBase($conn)
            ->where('rp.fk_uss', $fk_uss);
    }

    // misma consulta sin filtrar por usuario
    // publico: lo usa Aprobacion para los gastos de rendiciones de otros usuarios;
    // quien la use debe restringirla (ej. por ids de rendicion ya autorizados)
    public function queryGastosBase($conn){

        return $conn->table('rediciones.gasto as g')
            ->join('rediciones.rendidor_politica as rp', 'rp.id', '=', 'g.fk_rendidor')
            ->join('rediciones.politica as p', 'p.id', '=', 'rp.fk_politica')
            ->leftJoin('rediciones.rendicion as r', 'r.id', '=', 'g.fk_rendicion')
            ->leftJoin('rediciones.cuenta_gasto as c', 'c.id', '=', 'g.fk_cuenta')
            ->leftJoin('rediciones.empresa as e', 'e.id', '=', 'g.fk_empresa')
            ->leftJoin('rediciones.moneda as m', 'm.id', '=', 'g.fk_moneda')
            ->leftJoin('rediciones.tipo_documento as td', 'td.id', '=', 'g.fk_tipo_documento')
            ->orderByDesc('g.fecha_gasto')
            ->orderByDesc('g.id')
            ->select([
                'g.id',
                'g.fk_rendidor as id_rendidor_politica',
                'rp.fk_politica',
                'p.nombre as politica_nombre',
                // false si la relacion o la politica fueron desactivadas (eliminacion pasiva): no se puede rendir
                DB::raw('(rp.activo and p.activa) as politica_activa'),
                'g.fk_tipo_gasto',
                'g.estado',
                'g.proveedor',
                'g.monto',
                'g.fecha_gasto',
                'g.descripcion',
                'g.kilometros',
                'g.fk_tarifa_kilometro',
                'g.origen',
                'g.destino',
                'g.fecha',
                'g.fk_rendicion as id_rendicion',
                'r.estado as estado_rendicion',
                'r.fecha_pago',
                'c.id as cuenta_id',
                'c.codigo as cuenta_codigo',
                'c.nombre as cuenta_nombre',
                'e.id as empresa_id',
                'e.nombre as empresa_nombre',
                'm.id as moneda_id',
                'm.sigla as moneda_sigla',
                'm.nombre as moneda_nombre',
                'td.id as tipo_documento_id',
                'td.nombre as tipo_documento_nombre',
            ]);
    }

    public function formatGasto($g){
        return [
            "id" => $g->id,
            "id_rendidor_politica" => $g->id_rendidor_politica,
            "fk_politica" => $g->fk_politica,
            "politica" => $g->politica_nombre,
            "politica_activa" => (bool) $g->politica_activa,
            "fk_tipo_gasto" => $g->fk_tipo_gasto,
            // boleta o factura; null en gastos de distancia y en gastos de monto anteriores al tipo de documento
            "tipo_documento" => $g->tipo_documento_id === null ? null : [
                "id" => $g->tipo_documento_id,
                "nombre" => $g->tipo_documento_nombre,
            ],
            "estado" => $g->estado,
            "proveedor" => $g->proveedor,
            "monto" => $g->monto,
            "fecha_gasto" => $g->fecha_gasto,
            "descripcion" => $g->descripcion,
            "kilometros" => $g->kilometros,
            "fk_tarifa_kilometro" => $g->fk_tarifa_kilometro,
            "origen" => $g->origen,
            "destino" => $g->destino,
            "fecha" => $g->fecha,
            "id_rendicion" => $g->id_rendicion,
            "estado_rendicion" => $g->estado_rendicion,
            "fecha_pago" => $g->fecha_pago,
            "cuenta" => $g->cuenta_id === null ? null : [
                "id" => $g->cuenta_id,
                "codigo" => $g->cuenta_codigo,
                "nombre" => $g->cuenta_nombre,
            ],
            "empresa" => $g->empresa_id === null ? null : [
                "id" => $g->empresa_id,
                "nombre" => $g->empresa_nombre,
            ],
            "moneda" => $g->moneda_id === null ? null : [
                "id" => $g->moneda_id,
                "sigla" => $g->moneda_sigla,
                "nombre" => $g->moneda_nombre,
            ],
        ];
    }

}
