<?php

namespace App\App_gastos\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Gasto extends Model
{
    const ESTADO_GASTO_SIN_RENDIR   = 'sin_rendir';
    const ESTADO_GASTO_EN_RENDICION = 'en_rendicion';
    const ESTADO_GASTO_PAGADO       = 'pagado';

    const TIPO_GASTO_MONTO     = 1;
    const TIPO_GASTO_DISTANCIA = 2;

    // ids de rediciones.moneda (tabla sincronizada de gesvaldivieso)
    const MONEDA_CLP = 9001;
    const MONEDA_USD = 9002;

    const MONTO_MAXIMO = 99999999.99; // numeric(10, 2)

    const DIAS_PAGADOS = 90;

    // $fk_uss es el id de user_system_core
    public function getGastos($fk_uss){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "activos" => [],
            "pagados" => [],
        ];

        try {
            $conn = DB::connection("pgsql");

            // activos: sin rendir y en rendicion
            $activos = $this->queryGastos($conn, $fk_uss)
                ->whereIn('g.estado', [self::ESTADO_GASTO_SIN_RENDIR, self::ESTADO_GASTO_EN_RENDICION])
                ->get();

            // pagados: se filtra por fecha de pago de la rendicion, no por fecha de creacion del gasto
            $pagados = $this->queryGastos($conn, $fk_uss)
                ->where('g.estado', self::ESTADO_GASTO_PAGADO)
                ->where('r.fecha_pago', '>=', now()->subDays(self::DIAS_PAGADOS))
                ->get();

            $dataReturn["activos"] = $activos->map(fn ($g) => $this->formatGasto($g))->values()->all();
            $dataReturn["pagados"] = $pagados->map(fn ($g) => $this->formatGasto($g))->values()->all();
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('getGastos: '.$e->getMessage());
            $dataReturn["message"] = "No fue posible obtener los gastos";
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

    // reglas comunes al crear un gasto: rendidor del usuario activo con politica activa,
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

        return $conn->table('rediciones.gasto as g')
            ->join('rediciones.rendidor_politica as rp', 'rp.id', '=', 'g.fk_rendidor')
            ->join('rediciones.politica as p', 'p.id', '=', 'rp.fk_politica')
            ->leftJoin('rediciones.rendicion as r', 'r.id', '=', 'g.fk_rendicion')
            ->leftJoin('rediciones.cuenta_gasto as c', 'c.id', '=', 'g.fk_cuenta')
            ->leftJoin('rediciones.empresa as e', 'e.id', '=', 'g.fk_empresa')
            ->leftJoin('rediciones.moneda as m', 'm.id', '=', 'g.fk_moneda')
            ->where('rp.fk_uss', $fk_uss)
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
