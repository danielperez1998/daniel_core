<?php

namespace App\App_gastos\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Rendicion extends Model
{
    const ESTADO_RENDICION_BORRADOR  = 'borrador';
    const ESTADO_RENDICION_ENVIADA   = 'enviada';
    const ESTADO_RENDICION_APROBADA  = 'aprobada';
    const ESTADO_RENDICION_RECHAZADA = 'rechazada';
    const ESTADO_RENDICION_PAGADA    = 'pagada';

    const DIAS_PAGADAS = 90;

    // $fk_uss es el id de user_system_core
    public function getRendiciones($fk_uss){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "activas" => [],
            "pagadas" => [],
        ];

        try {
            $conn = DB::connection("pgsql");

            $activas = $this->queryRendiciones($conn, $fk_uss)
                ->whereIn('r.estado', [
                    self::ESTADO_RENDICION_BORRADOR,
                    self::ESTADO_RENDICION_ENVIADA,
                    self::ESTADO_RENDICION_APROBADA,
                    self::ESTADO_RENDICION_RECHAZADA,
                ])
                ->get();

            $pagadas = $this->queryRendiciones($conn, $fk_uss)
                ->where('r.estado', self::ESTADO_RENDICION_PAGADA)
                ->where('r.fecha_pago', '>=', now()->subDays(self::DIAS_PAGADAS))
                ->get();

            // gastos de todas las rendiciones en una sola consulta, agrupados por rendicion
            $gastos = $this->getGastosPorRendicion(
                $conn, $fk_uss,
                $activas->pluck('id')->merge($pagadas->pluck('id'))->all()
            );

            $dataReturn["activas"] = $activas->map(fn ($r) => $this->formatRendicion($r, $gastos))->values()->all();
            $dataReturn["pagadas"] = $pagadas->map(fn ($r) => $this->formatRendicion($r, $gastos))->values()->all();
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('getRendiciones: '.$e->getMessage());
            $dataReturn["message"] = "No fue posible obtener las rendiciones";
        }

        return $dataReturn;
    }

    // $fk_uss es el id de user_system_core
    // $datos ya viene validado en formato por el controlador; aqui se validan las reglas de negocio
    // crea la rendicion en borrador y le asigna los gastos marcados (todo o nada)
    public function crearRendicion($fk_uss, $datos){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "status" => 422,
            "rendicion" => null,
        ];

        try {
            $conn = DB::connection("pgsql");

            $idsGastos = array_values(array_unique(array_map('intval', $datos['gastos'])));

            // la transaccion retorna el id creado, o un string con el mensaje de error de negocio
            $resultado = $conn->transaction(function () use ($conn, $fk_uss, $datos, $idsGastos) {

                // eliminacion pasiva: relacion o politica inactiva no permite rendir
                $rendidor = $conn->table('rediciones.rendidor_politica as rp')
                    ->join('rediciones.politica as p', 'p.id', '=', 'rp.fk_politica')
                    ->where('rp.id', $datos['fk_rendidor'])
                    ->where('rp.fk_uss', $fk_uss)
                    ->where('rp.activo', true)
                    ->where('p.activa', true)
                    ->first(['rp.id']);

                if (!$rendidor) {
                    return "La política seleccionada no está disponible";
                }

                // se bloquean los gastos para que dos solicitudes simultaneas no los tomen a la vez
                $gastos = $conn->table('rediciones.gasto')
                    ->whereIn('id', $idsGastos)
                    ->where('fk_rendidor', $rendidor->id)
                    ->lockForUpdate()
                    ->get(['id', 'estado', 'fk_rendicion', 'fk_empresa', 'fk_moneda']);

                if ($gastos->count() !== count($idsGastos)) {
                    return "Algunos gastos seleccionados no corresponden a la política";
                }

                $noDisponibles = $gastos->filter(fn ($g) =>
                    $g->estado !== Gasto::ESTADO_GASTO_SIN_RENDIR || $g->fk_rendicion !== null
                );

                if ($noDisponibles->isNotEmpty()) {
                    return "Algunos gastos seleccionados ya no están sin rendir";
                }

                // empresa y moneda las definen los gastos: todos deben compartirlas
                if ($gastos->pluck('fk_empresa')->unique()->count() > 1
                    || $gastos->pluck('fk_moneda')->unique()->count() > 1) {
                    return "Todos los gastos deben tener la misma empresa y moneda";
                }

                $idRendicion = $conn->table('rediciones.rendicion')->insertGetId([
                    'fk_rendidor' => $rendidor->id,
                    'estado'      => self::ESTADO_RENDICION_BORRADOR,
                    'fecha'       => now(),
                ]);

                $conn->table('rediciones.gasto')
                    ->whereIn('id', $idsGastos)
                    ->update([
                        'fk_rendicion' => $idRendicion,
                        'estado'       => Gasto::ESTADO_GASTO_EN_RENDICION,
                    ]);

                return $idRendicion;
            });

            if (is_string($resultado)) {
                $dataReturn["message"] = $resultado;
                return $dataReturn;
            }

            $rendicion = $this->queryRendiciones($conn, $fk_uss)
                ->where('r.id', $resultado)
                ->first();

            $gastos = $this->getGastosPorRendicion($conn, $fk_uss, [$resultado]);

            $dataReturn["rendicion"] = $this->formatRendicion($rendicion, $gastos);
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('crearRendicion: '.$e->getMessage());
            $dataReturn["status"] = 500;
            $dataReturn["message"] = "No fue posible crear la rendición";
        }

        return $dataReturn;
    }

    // $fk_uss es el id de user_system_core
    // $datos ya viene validado en formato por el controlador; aqui se validan las reglas de negocio
    // saca el gasto de una rendicion en borrador y lo deja sin rendir; la rendicion puede quedar sin gastos
    // no se revisa si la politica esta activa: quitar gastos es lo que debe hacer el usuario ante una eliminacion pasiva
    public function quitarGastoRendicion($fk_uss, $datos){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "status" => 422,
            "rendicion" => null,
        ];

        try {
            $conn = DB::connection("pgsql");

            $idRendicion = (int) $datos['id_rendicion'];
            $idGasto     = (int) $datos['id_gasto'];

            // la transaccion retorna null si todo salio bien, o un string con el mensaje de error de negocio
            $error = $conn->transaction(function () use ($conn, $fk_uss, $idRendicion, $idGasto) {

                // se bloquea solo la fila de la rendicion para que no se envie desde otro dispositivo a la vez
                $rendicion = $conn->table('rediciones.rendicion as r')
                    ->join('rediciones.rendidor_politica as rp', 'rp.id', '=', 'r.fk_rendidor')
                    ->where('r.id', $idRendicion)
                    ->where('rp.fk_uss', $fk_uss)
                    ->lock('for update of r')
                    ->first(['r.id', 'r.estado']);

                if (!$rendicion) {
                    return "La rendición no está disponible";
                }

                if ($rendicion->estado !== self::ESTADO_RENDICION_BORRADOR) {
                    return "La rendición ya no está en borrador";
                }

                $gasto = $conn->table('rediciones.gasto')
                    ->where('id', $idGasto)
                    ->where('fk_rendicion', $idRendicion)
                    ->lockForUpdate()
                    ->first(['id']);

                if (!$gasto) {
                    return "El gasto no pertenece a la rendición";
                }

                $conn->table('rediciones.gasto')
                    ->where('id', $idGasto)
                    ->update([
                        'fk_rendicion' => null,
                        'estado'       => Gasto::ESTADO_GASTO_SIN_RENDIR,
                    ]);

                return null;
            });

            if (is_string($error)) {
                $dataReturn["message"] = $error;
                return $dataReturn;
            }

            $rendicion = $this->queryRendiciones($conn, $fk_uss)
                ->where('r.id', $idRendicion)
                ->first();

            $gastos = $this->getGastosPorRendicion($conn, $fk_uss, [$idRendicion]);

            $dataReturn["rendicion"] = $this->formatRendicion($rendicion, $gastos);
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('quitarGastoRendicion: '.$e->getMessage());
            $dataReturn["status"] = 500;
            $dataReturn["message"] = "No fue posible quitar el gasto de la rendición";
        }

        return $dataReturn;
    }

    // $fk_uss es el id de user_system_core
    // $datos ya viene validado en formato por el controlador; aqui se validan las reglas de negocio
    // agrega gastos sin rendir a una rendicion en borrador de la misma politica (todo o nada)
    public function agregarGastosRendicion($fk_uss, $datos){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "status" => 422,
            "rendicion" => null,
        ];

        try {
            $conn = DB::connection("pgsql");

            $idRendicion = (int) $datos['id_rendicion'];
            $idsGastos   = array_values(array_unique(array_map('intval', $datos['gastos'])));

            // la transaccion retorna null si todo salio bien, o un string con el mensaje de error de negocio
            $error = $conn->transaction(function () use ($conn, $fk_uss, $idRendicion, $idsGastos) {

                // se bloquea solo la fila de la rendicion para que no se envie desde otro dispositivo a la vez
                $rendicion = $conn->table('rediciones.rendicion as r')
                    ->join('rediciones.rendidor_politica as rp', 'rp.id', '=', 'r.fk_rendidor')
                    ->join('rediciones.politica as p', 'p.id', '=', 'rp.fk_politica')
                    ->where('r.id', $idRendicion)
                    ->where('rp.fk_uss', $fk_uss)
                    ->lock('for update of r')
                    ->first(['r.id', 'r.estado', 'r.fk_rendidor', 'rp.activo', 'p.activa']);

                if (!$rendicion) {
                    return "La rendición no está disponible";
                }

                if ($rendicion->estado !== self::ESTADO_RENDICION_BORRADOR) {
                    return "La rendición ya no está en borrador";
                }

                // eliminacion pasiva: relacion o politica inactiva no permite agregar gastos
                if (!$rendicion->activo || !$rendicion->activa) {
                    return "La política seleccionada no está disponible";
                }

                // se bloquean los gastos para que dos solicitudes simultaneas no los tomen a la vez
                $gastos = $conn->table('rediciones.gasto')
                    ->whereIn('id', $idsGastos)
                    ->where('fk_rendidor', $rendicion->fk_rendidor)
                    ->lockForUpdate()
                    ->get(['id', 'estado', 'fk_rendicion', 'fk_empresa', 'fk_moneda']);

                if ($gastos->count() !== count($idsGastos)) {
                    return "Los gastos deben ser de la misma política que la rendición";
                }

                $noDisponibles = $gastos->filter(fn ($g) =>
                    $g->estado !== Gasto::ESTADO_GASTO_SIN_RENDIR || $g->fk_rendicion !== null
                );

                if ($noDisponibles->isNotEmpty()) {
                    return "Uno de los gastos ya está en otra rendición";
                }

                if ($gastos->pluck('fk_empresa')->unique()->count() > 1
                    || $gastos->pluck('fk_moneda')->unique()->count() > 1) {
                    return "Todos los gastos deben tener la misma empresa y moneda";
                }

                // si la rendicion ya tiene gastos, empresa y moneda las definen ellos
                $actual = $conn->table('rediciones.gasto')
                    ->where('fk_rendicion', $idRendicion)
                    ->first(['fk_empresa', 'fk_moneda']);

                $nuevo = $gastos->first();

                if ($actual && ($actual->fk_empresa !== $nuevo->fk_empresa
                             || $actual->fk_moneda  !== $nuevo->fk_moneda)) {
                    return "Los gastos deben tener la misma empresa y moneda que la rendición";
                }

                $conn->table('rediciones.gasto')
                    ->whereIn('id', $idsGastos)
                    ->update([
                        'fk_rendicion' => $idRendicion,
                        'estado'       => Gasto::ESTADO_GASTO_EN_RENDICION,
                    ]);

                return null;
            });

            if (is_string($error)) {
                $dataReturn["message"] = $error;
                return $dataReturn;
            }

            $rendicion = $this->queryRendiciones($conn, $fk_uss)
                ->where('r.id', $idRendicion)
                ->first();

            $gastos = $this->getGastosPorRendicion($conn, $fk_uss, [$idRendicion]);

            $dataReturn["rendicion"] = $this->formatRendicion($rendicion, $gastos);
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('agregarGastosRendicion: '.$e->getMessage());
            $dataReturn["status"] = 500;
            $dataReturn["message"] = "No fue posible agregar los gastos a la rendición";
        }

        return $dataReturn;
    }

    // $fk_uss es el id de user_system_core
    // $datos ya viene validado en formato por el controlador; aqui se validan las reglas de negocio
    // envia a revision una rendicion en borrador; los gastos no cambian (siguen en_rendicion)
    // el aprobador se asigna segun el total en CLP: aprobador1 hasta max_aprobador1, sobre eso aprobador2 (sin limite)
    public function enviarRendicion($fk_uss, $datos){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "status" => 422,
            "rendicion" => null,
        ];

        try {
            $conn = DB::connection("pgsql");

            $idRendicion = (int) $datos['id_rendicion'];

            // la transaccion retorna null si todo salio bien, o un string con el mensaje de error de negocio
            $error = $conn->transaction(function () use ($conn, $fk_uss, $idRendicion) {

                // se bloquea solo la fila de la rendicion para que no se agreguen ni quiten gastos desde otro dispositivo
                $rendicion = $conn->table('rediciones.rendicion as r')
                    ->join('rediciones.rendidor_politica as rp', 'rp.id', '=', 'r.fk_rendidor')
                    ->join('rediciones.politica as p', 'p.id', '=', 'rp.fk_politica')
                    ->where('r.id', $idRendicion)
                    ->where('rp.fk_uss', $fk_uss)
                    ->lock('for update of r')
                    ->first([
                        'r.id', 'r.estado', 'r.fk_rendidor', 'rp.activo', 'p.activa',
                        'p.fk_aprobador1', 'p.max_aprobador1', 'p.fk_aprobador2',
                    ]);

                if (!$rendicion) {
                    return "La rendición no está disponible";
                }

                if ($rendicion->estado !== self::ESTADO_RENDICION_BORRADOR) {
                    return "La rendición ya no está en borrador";
                }

                // eliminacion pasiva: relacion o politica inactiva no permite enviar
                if (!$rendicion->activo || !$rendicion->activa) {
                    return "La política seleccionada no está disponible";
                }

                $gastos = $conn->table('rediciones.gasto')
                    ->where('fk_rendicion', $idRendicion)
                    ->lockForUpdate()
                    ->get(['id', 'fk_rendidor', 'estado', 'fk_empresa', 'fk_moneda', 'monto']);

                if ($gastos->isEmpty()) {
                    return "Agrega al menos un gasto antes de enviar";
                }

                $invalidos = $gastos->filter(fn ($g) =>
                    $g->fk_rendidor !== $rendicion->fk_rendidor
                    || $g->estado !== Gasto::ESTADO_GASTO_EN_RENDICION
                );

                if ($invalidos->isNotEmpty()) {
                    return "La rendición tiene gastos que no son válidos";
                }

                if ($gastos->pluck('fk_empresa')->unique()->count() > 1
                    || $gastos->pluck('fk_moneda')->unique()->count() > 1) {
                    return "Todos los gastos deben tener la misma empresa y moneda";
                }

                // asignacion de aprobador segun politica
                if ($rendicion->fk_aprobador1 === null) {
                    return "La política no tiene un aprobador asignado";
                }

                $fkAprobador = $rendicion->fk_aprobador1;

                // sin maximo el aprobador1 no tiene limite
                if ($rendicion->max_aprobador1 !== null) {

                    $fkMoneda = $gastos->first()->fk_moneda;
                    $valorClp = 1;

                    if ((int) $fkMoneda !== Gasto::MONEDA_CLP) {
                        // ultimo tipo de cambio disponible para la moneda
                        $tipoCambio = $conn->table('rediciones.tipo_cambio')
                            ->where('fk_moneda', $fkMoneda)
                            ->where('fecha', '<=', now()->toDateString())
                            ->orderByDesc('fecha')
                            ->orderByDesc('id')
                            ->first(['valor_clp']);

                        if (!$tipoCambio) {
                            return "No hay tipo de cambio disponible para la moneda de la rendición";
                        }

                        $valorClp = (int) $tipoCambio->valor_clp;
                    }

                    // monto es numeric(10, 2): se redondea la suma a 2 para eliminar ruido de punto flotante
                    $total    = round($gastos->sum(fn ($g) => (float) $g->monto), 2);
                    $totalClp = round($total * $valorClp, 2);

                    if ($totalClp > (int) $rendicion->max_aprobador1) {
                        if ($rendicion->fk_aprobador2 === null) {
                            return "El monto de la rendición excede el límite de aprobación de la política";
                        }
                        $fkAprobador = $rendicion->fk_aprobador2;
                    }
                }

                // se limpian los datos de un rechazo anterior; la fecha de la rendicion no cambia
                $conn->table('rediciones.rendicion')
                    ->where('id', $idRendicion)
                    ->update([
                        'estado'         => self::ESTADO_RENDICION_ENVIADA,
                        'fk_aprobador'   => $fkAprobador,
                        'motivo_rechazo' => null,
                        'fecha_rechazo'  => null,
                    ]);

                return null;
            });

            if (is_string($error)) {
                $dataReturn["message"] = $error;
                return $dataReturn;
            }

            $rendicion = $this->queryRendiciones($conn, $fk_uss)
                ->where('r.id', $idRendicion)
                ->first();

            $gastos = $this->getGastosPorRendicion($conn, $fk_uss, [$idRendicion]);

            $dataReturn["rendicion"] = $this->formatRendicion($rendicion, $gastos);
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('enviarRendicion: '.$e->getMessage());
            $dataReturn["status"] = 500;
            $dataReturn["message"] = "No fue posible enviar la rendición";
        }

        return $dataReturn;
    }

    // $fk_uss es el id de user_system_core
    // $datos ya viene validado en formato por el controlador; aqui se validan las reglas de negocio
    // pasa a borrador una rendicion rechazada para que el usuario la corrija y la vuelva a enviar
    // se conservan motivo_rechazo y fecha_rechazo (se limpian al enviar); los gastos no cambian (siguen en_rendicion)
    // no se revisa si la politica esta activa: si se desactivo, el usuario debe poder quitar los gastos;
    // enviar ya bloquea una politica inactiva
    public function corregirRendicion($fk_uss, $datos){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "status" => 422,
            "rendicion" => null,
        ];

        try {
            $conn = DB::connection("pgsql");

            $idRendicion = (int) $datos['id_rendicion'];

            // la transaccion retorna null si todo salio bien, o un string con el mensaje de error de negocio
            $error = $conn->transaction(function () use ($conn, $fk_uss, $idRendicion) {

                // se bloquea solo la fila de la rendicion para que no se corrija desde otro dispositivo a la vez
                $rendicion = $conn->table('rediciones.rendicion as r')
                    ->join('rediciones.rendidor_politica as rp', 'rp.id', '=', 'r.fk_rendidor')
                    ->where('r.id', $idRendicion)
                    ->where('rp.fk_uss', $fk_uss)
                    ->lock('for update of r')
                    ->first(['r.id', 'r.estado']);

                if (!$rendicion) {
                    return "La rendición no está disponible";
                }

                if ($rendicion->estado !== self::ESTADO_RENDICION_RECHAZADA) {
                    return "La rendición no está rechazada";
                }

                // un borrador no tiene aprobador; se vuelve a asignar al enviar
                $conn->table('rediciones.rendicion')
                    ->where('id', $idRendicion)
                    ->update([
                        'estado'       => self::ESTADO_RENDICION_BORRADOR,
                        'fk_aprobador' => null,
                    ]);

                return null;
            });

            if (is_string($error)) {
                $dataReturn["message"] = $error;
                return $dataReturn;
            }

            $rendicion = $this->queryRendiciones($conn, $fk_uss)
                ->where('r.id', $idRendicion)
                ->first();

            $gastos = $this->getGastosPorRendicion($conn, $fk_uss, [$idRendicion]);

            $dataReturn["rendicion"] = $this->formatRendicion($rendicion, $gastos);
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('corregirRendicion: '.$e->getMessage());
            $dataReturn["status"] = 500;
            $dataReturn["message"] = "No fue posible corregir la rendición";
        }

        return $dataReturn;
    }

    // rendiciones de todas las relaciones rendidor_politica del usuario (activas o no)
    private function queryRendiciones($conn, $fk_uss){

        return $conn->table('rediciones.rendicion as r')
            ->join('rediciones.rendidor_politica as rp', 'rp.id', '=', 'r.fk_rendidor')
            ->join('rediciones.politica as p', 'p.id', '=', 'rp.fk_politica')
            ->where('rp.fk_uss', $fk_uss)
            ->orderByDesc('r.fecha')
            ->orderByDesc('r.id')
            ->select([
                'r.id',
                'r.fk_rendidor as id_rendidor_politica',
                'p.nombre as politica',
                'r.fecha',
                'r.estado',
                'r.descripcion',
                'r.motivo_rechazo',
                'r.fecha_pago',
            ]);
    }

    // retorna los gastos ya formateados (mismo formato que getGastos) agrupados por id de rendicion
    private function getGastosPorRendicion($conn, $fk_uss, $idsRendicion){

        if (empty($idsRendicion)) {
            return collect();
        }

        $modelGasto = new Gasto;

        return $modelGasto->queryGastos($conn, $fk_uss)
            ->whereIn('g.fk_rendicion', $idsRendicion)
            ->get()
            ->groupBy('id_rendicion')
            ->map(fn ($lista) => $lista->map(fn ($g) => $modelGasto->formatGasto($g))->values()->all());
    }

    private function formatRendicion($r, $gastos){
        return [
            "id" => $r->id,
            "id_rendidor_politica" => $r->id_rendidor_politica,
            "politica" => $r->politica,
            "fecha" => $r->fecha,
            "estado" => $r->estado,
            "descripcion" => $r->descripcion,
            "motivo_rechazo" => $r->motivo_rechazo,
            "fecha_pago" => $r->fecha_pago,
            "gastos" => $gastos->get($r->id, []),
        ];
    }

}
