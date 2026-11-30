<?php

namespace App\App_gastos\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Aprobacion extends Model
{
    const DIAS_REVISADAS = 90;

    // fecha de revision: fecha_rechazo si esta rechazada; fecha_aprobado si esta aprobada o pagada; null si esta enviada
    const SQL_FECHA_REVISION = "case when r.estado = '".Rendicion::ESTADO_RENDICION_RECHAZADA."' then r.fecha_rechazo"
        ." when r.estado in ('".Rendicion::ESTADO_RENDICION_APROBADA."', '".Rendicion::ESTADO_RENDICION_PAGADA."') then r.fecha_aprobado"
        ." else null end";

    // $fk_uss es el id de user_system_core (el aprobador)
    // pendientes: enviadas cuyo aprobador hoy (segun nivel_aprobacion y la politica) es el usuario
    // revisadas: aprobadas, rechazadas o pagadas que reviso el usuario (fk_aprobador) en los ultimos DIAS_REVISADAS dias
    // no se filtra por politica activa
    public function getAprobaciones($fk_uss){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "pendientes" => [],
            "revisadas" => [],
        ];

        try {
            $conn = DB::connection("pgsql");

            $pendientes = $this->queryAprobaciones($conn)
                ->where('r.estado', Rendicion::ESTADO_RENDICION_ENVIADA)
                ->where(function ($q) use ($fk_uss) {
                    $q->where(function ($q1) use ($fk_uss) {
                        $q1->where('r.nivel_aprobacion', Rendicion::NIVEL_APROBACION_1)
                            ->where('p.fk_aprobador1', $fk_uss);
                    })->orWhere(function ($q2) use ($fk_uss) {
                        $q2->where('r.nivel_aprobacion', Rendicion::NIVEL_APROBACION_2)
                            ->where('p.fk_aprobador2', $fk_uss);
                    });
                })
                ->orderBy('r.fecha_envio')
                ->orderBy('r.id')
                ->get();

            $revisadas = $this->queryAprobaciones($conn)
                ->where('r.fk_aprobador', $fk_uss)
                ->whereIn('r.estado', [
                    Rendicion::ESTADO_RENDICION_APROBADA,
                    Rendicion::ESTADO_RENDICION_RECHAZADA,
                    Rendicion::ESTADO_RENDICION_PAGADA,
                ])
                ->whereRaw('('.self::SQL_FECHA_REVISION.') >= ?', [now()->subDays(self::DIAS_REVISADAS)])
                ->orderByRaw('('.self::SQL_FECHA_REVISION.') desc')
                ->orderByDesc('r.id')
                ->get();

            // gastos de todas las rendiciones en una sola consulta, agrupados por rendicion
            $gastos = $this->getGastosPorRendicion(
                $conn,
                $pendientes->pluck('id')->merge($revisadas->pluck('id'))->unique()->values()->all()
            );

            $dataReturn["pendientes"] = $pendientes->map(fn ($r) => $this->formatAprobacion($r, $gastos))->values()->all();
            $dataReturn["revisadas"] = $revisadas->map(fn ($r) => $this->formatAprobacion($r, $gastos))->values()->all();
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('getAprobaciones: '.$e->getMessage());
            $dataReturn["message"] = "No fue posible obtener las aprobaciones";
        }

        return $dataReturn;
    }

    // $fk_uss es el id de user_system_core (el aprobador)
    // puede ver el comprobante si la rendicion del gasto la reviso el usuario (fk_aprobador; sin limite de fecha),
    // o si esta enviada y el usuario es hoy el aprobador del nivel actual segun la politica
    // fk_aprobador solo tiene valor en aprobadas, rechazadas o pagadas: corregirRendicion lo deja en null
    public function getComprobanteAprobacion($fk_uss, $idGasto){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "status" => 422,
            "comprobante" => null,
        ];

        try {
            $conn = DB::connection("pgsql");

            $gasto = $conn->table('rediciones.gasto as g')
                ->join('rediciones.rendicion as r', 'r.id', '=', 'g.fk_rendicion')
                ->join('rediciones.rendidor_politica as rp', 'rp.id', '=', 'r.fk_rendidor')
                ->join('rediciones.politica as p', 'p.id', '=', 'rp.fk_politica')
                ->where('g.id', $idGasto)
                ->first([
                    'g.id',
                    'g.fk_tipo_gasto',
                    'r.estado',
                    'r.fk_aprobador',
                    'r.nivel_aprobacion',
                    'p.fk_aprobador1',
                    'p.fk_aprobador2',
                ]);

            if (!$gasto) {
                $dataReturn["message"] = "El gasto no existe o no pertenece a una rendición";
                return $dataReturn;
            }

            if (!$this->puedeVerRendicion($fk_uss, $gasto)) {
                $dataReturn["message"] = "No tiene permiso para ver este comprobante";
                return $dataReturn;
            }

            $comprobante = (new Gasto)->leerComprobante($conn, $gasto->id, $gasto->fk_tipo_gasto);

            if ($comprobante === null) {
                $dataReturn["message"] = "El gasto no tiene comprobante";
                return $dataReturn;
            }

            $dataReturn["comprobante"] = $comprobante;
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('getComprobanteAprobacion: '.$e->getMessage());
            $dataReturn["status"] = 500;
            $dataReturn["message"] = "No fue posible obtener el comprobante";
        }

        return $dataReturn;
    }

    // $fk_uss es el id de user_system_core (el aprobador)
    // $datos ya viene validado en formato por el controlador; aqui se validan las reglas de negocio
    // aprueba una rendicion enviada; solo la aprueba el aprobador del nivel actual (una sola aprobacion, tambien en nivel 2)
    // registra fk_aprobador y fecha_aprobado; los gastos no cambian (siguen en_rendicion hasta el pago)
    // no se filtra por politica activa (igual que getAprobaciones)
    public function aprobarRendicion($fk_uss, $datos){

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

                // se bloquea solo la fila de la rendicion para que no se apruebe o rechace a la vez desde otro dispositivo
                $rendicion = $conn->table('rediciones.rendicion as r')
                    ->join('rediciones.rendidor_politica as rp', 'rp.id', '=', 'r.fk_rendidor')
                    ->join('rediciones.politica as p', 'p.id', '=', 'rp.fk_politica')
                    ->where('r.id', $idRendicion)
                    ->lock('for update of r')
                    ->first([
                        'r.id',
                        'r.estado',
                        'r.nivel_aprobacion',
                        'rp.fk_uss',
                        'p.fk_aprobador1',
                        'p.fk_aprobador2',
                    ]);

                if (!$rendicion) {
                    return "La rendición no está disponible";
                }

                if ($rendicion->estado !== Rendicion::ESTADO_RENDICION_ENVIADA) {
                    return "La rendición ya no está pendiente de aprobación";
                }

                // respaldo: el mantenedor de politicas ya impide que el aprobador sea rendidor de la politica
                /*
                if ((int) $rendicion->fk_uss === (int) $fk_uss) {
                    return "No puede aprobar su propia rendición";
                }
                */
                if (!$this->esAprobadorActual($fk_uss, $rendicion)) {
                    return "No tiene permiso para aprobar esta rendición";
                }

                $conn->table('rediciones.rendicion')
                    ->where('id', $idRendicion)
                    ->update([
                        'estado'         => Rendicion::ESTADO_RENDICION_APROBADA,
                        'fk_aprobador'   => $fk_uss,
                        'fecha_aprobado' => now(),
                    ]);

                return null;
            });

            if (is_string($error)) {
                $dataReturn["message"] = $error;
                return $dataReturn;
            }

            // fuera de la transaccion: solo se notifica si la aprobacion quedo guardada
            (new NotificacionGasto)->rendicionAprobada($idRendicion);

            $rendicion = $this->queryAprobaciones($conn)
                ->where('r.id', $idRendicion)
                ->first();

            $gastos = $this->getGastosPorRendicion($conn, [$idRendicion]);

            $dataReturn["rendicion"] = $this->formatAprobacion($rendicion, $gastos);
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('aprobarRendicion: '.$e->getMessage());
            $dataReturn["status"] = 500;
            $dataReturn["message"] = "No fue posible aprobar la rendición";
        }

        return $dataReturn;
    }

    // $fk_uss es el id de user_system_core (el aprobador)
    // $datos ya viene validado en formato por el controlador; aqui se validan las reglas de negocio
    // rechaza una rendicion enviada; solo la rechaza el aprobador del nivel actual
    // registra fk_aprobador, fecha_rechazo y motivo_rechazo (sin espacios al inicio ni al final; obligatorio)
    // los gastos no cambian (siguen en_rendicion); el rendidor la corrige con corregirRendicion o la elimina
    // no se filtra por politica activa (igual que getAprobaciones)
    public function rechazarRendicion($fk_uss, $datos){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "status" => 422,
            "rendicion" => null,
        ];

        try {
            $conn = DB::connection("pgsql");

            $idRendicion = (int) $datos['id_rendicion'];
            $motivo      = trim((string) ($datos['motivo_rechazo'] ?? ''));

            if ($motivo === '') {
                $dataReturn["message"] = "Ingresa el motivo del rechazo";
                return $dataReturn;
            }

            // la transaccion retorna null si todo salio bien, o un string con el mensaje de error de negocio
            $error = $conn->transaction(function () use ($conn, $fk_uss, $idRendicion, $motivo) {

                // se bloquea solo la fila de la rendicion para que no se apruebe o rechace a la vez desde otro dispositivo
                $rendicion = $conn->table('rediciones.rendicion as r')
                    ->join('rediciones.rendidor_politica as rp', 'rp.id', '=', 'r.fk_rendidor')
                    ->join('rediciones.politica as p', 'p.id', '=', 'rp.fk_politica')
                    ->where('r.id', $idRendicion)
                    ->lock('for update of r')
                    ->first([
                        'r.id',
                        'r.estado',
                        'r.nivel_aprobacion',
                        'p.fk_aprobador1',
                        'p.fk_aprobador2',
                    ]);

                if (!$rendicion) {
                    return "La rendición no está disponible";
                }

                if ($rendicion->estado !== Rendicion::ESTADO_RENDICION_ENVIADA) {
                    return "La rendición ya no está pendiente de aprobación";
                }

                if (!$this->esAprobadorActual($fk_uss, $rendicion)) {
                    return "No tiene permiso para rechazar esta rendición";
                }

                $conn->table('rediciones.rendicion')
                    ->where('id', $idRendicion)
                    ->update([
                        'estado'         => Rendicion::ESTADO_RENDICION_RECHAZADA,
                        'fk_aprobador'   => $fk_uss,
                        'fecha_rechazo'  => now(),
                        'motivo_rechazo' => $motivo,
                    ]);

                return null;
            });

            if (is_string($error)) {
                $dataReturn["message"] = $error;
                return $dataReturn;
            }

            // fuera de la transaccion: solo se notifica si el rechazo quedo guardado
            (new NotificacionGasto)->rendicionRechazada($idRendicion);

            $rendicion = $this->queryAprobaciones($conn)
                ->where('r.id', $idRendicion)
                ->first();

            $gastos = $this->getGastosPorRendicion($conn, [$idRendicion]);

            $dataReturn["rendicion"] = $this->formatAprobacion($rendicion, $gastos);
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('rechazarRendicion: '.$e->getMessage());
            $dataReturn["status"] = 500;
            $dataReturn["message"] = "No fue posible rechazar la rendición";
        }

        return $dataReturn;
    }

    // $r trae estado, fk_aprobador y nivel_aprobacion de la rendicion, y fk_aprobador1 y fk_aprobador2 de su politica
    private function puedeVerRendicion($fk_uss, $r){

        if ($r->fk_aprobador !== null && (int) $r->fk_aprobador === (int) $fk_uss) {
            return true;
        }

        if ($r->estado !== Rendicion::ESTADO_RENDICION_ENVIADA) {
            return false;
        }

        return $this->esAprobadorActual($fk_uss, $r);
    }

    // el usuario es hoy el aprobador del nivel de la rendicion (nivel 1 -> fk_aprobador1, nivel 2 -> fk_aprobador2)
    // $r trae nivel_aprobacion de la rendicion, y fk_aprobador1 y fk_aprobador2 de su politica
    private function esAprobadorActual($fk_uss, $r){

        $aprobadorActual = match ((int) $r->nivel_aprobacion) {
            Rendicion::NIVEL_APROBACION_1 => $r->fk_aprobador1,
            Rendicion::NIVEL_APROBACION_2 => $r->fk_aprobador2,
            default => null,
        };

        return $aprobadorActual !== null && (int) $aprobadorActual === (int) $fk_uss;
    }

    // rendiciones con su politica y el usuario rendidor; sin filtro de usuario: quien la use debe restringirla
    private function queryAprobaciones($conn){

        $users = config('danielCore.tables.users');

        return $conn->table('rediciones.rendicion as r')
            ->join('rediciones.rendidor_politica as rp', 'rp.id', '=', 'r.fk_rendidor')
            ->join('rediciones.politica as p', 'p.id', '=', 'rp.fk_politica')
            ->join("$users as u", 'u.id', '=', 'rp.fk_uss')
            ->select([
                'r.id',
                'r.fk_rendidor as id_rendidor_politica',
                'p.nombre as politica',
                'r.fecha',
                'r.estado',
                'r.descripcion',
                'r.motivo_rechazo',
                'r.fecha_pago',
                'r.fecha_envio',
                'r.nivel_aprobacion',
                DB::raw('('.self::SQL_FECHA_REVISION.') as fecha_revision'),
                'u.nombre as rendidor_nombre',
                'u.email as rendidor_email',
            ]);
    }

    // retorna los gastos ya formateados (mismo formato que getGastos) agrupados por id de rendicion
    // $idsRendicion ya vienen restringidos a las rendiciones del aprobador
    private function getGastosPorRendicion($conn, $idsRendicion){

        if (empty($idsRendicion)) {
            return collect();
        }

        $modelGasto = new Gasto;

        return $modelGasto->queryGastosBase($conn)
            ->whereIn('g.fk_rendicion', $idsRendicion)
            ->get()
            ->groupBy('id_rendicion')
            ->map(fn ($lista) => $lista->map(fn ($g) => $modelGasto->formatGasto($g))->values()->all());
    }

    private function formatAprobacion($r, $gastos){
        return [
            "id" => $r->id,
            "id_rendidor_politica" => $r->id_rendidor_politica,
            "politica" => $r->politica,
            "fecha" => $r->fecha,
            "estado" => $r->estado,
            "descripcion" => $r->descripcion,
            "motivo_rechazo" => $r->motivo_rechazo,
            "fecha_pago" => $r->fecha_pago,
            "fecha_envio" => $r->fecha_envio,
            "nivel_aprobacion" => $r->nivel_aprobacion === null ? null : (int) $r->nivel_aprobacion,
            "fecha_revision" => $r->fecha_revision,
            "rendidor" => [
                "nombre" => $r->rendidor_nombre,
                "email" => $r->rendidor_email,
            ],
            "gastos" => $gastos->get($r->id, []),
        ];
    }

}
