<?php

namespace App\App_gastos\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

use App\App_gastos\Service\CursorService;

class Aprobacion extends Model
{
    // tamano maximo de pagina del historial (getAprobacionesRevisadas)
    const MAX_POR_PAGINA = 20;

    // fecha de revision: fecha_rechazo si esta rechazada; fecha_aprobado si esta aprobada o pagada; null si esta enviada
    const SQL_FECHA_REVISION = "case when r.estado = '".Rendicion::ESTADO_RENDICION_RECHAZADA."' then r.fecha_rechazo"
        ." when r.estado in ('".Rendicion::ESTADO_RENDICION_APROBADA."', '".Rendicion::ESTADO_RENDICION_PAGADA."') then r.fecha_aprobado"
        ." else null end";

    // $fk_uss es el id de user_system_core (el aprobador)
    // la aprobacion es secuencial segun rendicion_aprobador (copia del flujo al enviar)
    // pendientes: enviadas donde le toca al usuario (su fila sin resolver es la de menor orden sin resolver)
    // las en proceso y las revisadas (historial) van juntas en getAprobacionesRevisadas
    // no se filtra por politica activa
    public function getAprobaciones($fk_uss){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "pendientes" => [],
        ];

        try {
            $conn = DB::connection("pgsql");

            $pendientes = $this->queryAprobaciones($conn)
                ->where('r.estado', Rendicion::ESTADO_RENDICION_ENVIADA)
                ->whereExists(function ($q) use ($fk_uss) {
                    $q->select(DB::raw(1))
                        ->from('rediciones.rendicion_aprobador as ra')
                        ->whereColumn('ra.fk_rendicion', 'r.id')
                        ->where('ra.fk_uss', $fk_uss)
                        ->whereNull('ra.aprobado')
                        // no hay un aprobador anterior sin resolver
                        ->whereNotExists(function ($q2) {
                            $q2->select(DB::raw(1))
                                ->from('rediciones.rendicion_aprobador as ra2')
                                ->whereColumn('ra2.fk_rendicion', 'ra.fk_rendicion')
                                ->whereNull('ra2.aprobado')
                                ->whereColumn('ra2.orden', '<', 'ra.orden');
                        });
                })
                ->orderBy('r.fecha_envio')
                ->orderBy('r.id')
                ->get();

            // gastos de todas las rendiciones en una sola consulta, agrupados por rendicion
            $gastos = $this->getGastosPorRendicion($conn, $pendientes->pluck('id')->all());

            // copia del flujo de cada rendicion (rendicion_aprobador) ordenada por orden
            $aprobadores = $this->getAprobadoresPorRendicion($conn, $pendientes->pluck('id')->all());

            // fecha_resolucion siempre null: el paso del usuario aun no se resuelve (mismo formato que getAprobacionesRevisadas)
            $dataReturn["pendientes"] = $pendientes->map(fn ($r) => $this->formatAprobacion($r, $gastos) + [
                "fecha_resolucion" => null,
                "aprobadores" => $aprobadores->get($r->id, []),
            ])->values()->all();
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('getAprobaciones: '.$e->getMessage());
            $dataReturn["message"] = "No fue posible obtener las aprobaciones";
        }

        return $dataReturn;
    }

    // $fk_uss es el id de user_system_core (el aprobador)
    // $datos ya viene validado en formato por el controlador (cursor y limite opcionales)
    // en proceso + historial: enviadas, aprobadas, rechazadas o pagadas donde el usuario resolvio su paso (aprobado no null)
    // (una enviada con su paso resuelto es una en proceso: el usuario aprobo y faltan otros aprobadores)
    // paginado por cursor (scroll infinito); orden fecha_resolucion (la del paso del usuario) desc, id desc;
    // next_cursor null si no hay mas
    // no se filtra por politica activa
    public function getAprobacionesRevisadas($fk_uss, $datos){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "status" => 422,
            "rendiciones" => [],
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

            // fila del usuario en la copia del flujo; su fecha_resolucion define el orden
            $query = $this->queryAprobaciones($conn)
                ->join('rediciones.rendicion_aprobador as ra', function ($join) use ($fk_uss) {
                    $join->on('ra.fk_rendicion', '=', 'r.id')
                        ->where('ra.fk_uss', '=', $fk_uss)
                        ->whereNotNull('ra.aprobado');
                })
                ->addSelect('ra.fecha_resolucion')
                ->whereIn('r.estado', [
                    Rendicion::ESTADO_RENDICION_ENVIADA,
                    Rendicion::ESTADO_RENDICION_APROBADA,
                    Rendicion::ESTADO_RENDICION_RECHAZADA,
                    Rendicion::ESTADO_RENDICION_PAGADA,
                ])
                ->orderByDesc('ra.fecha_resolucion')
                ->orderByDesc('r.id');

            if ($cursor !== null) {
                $query->whereRaw('(ra.fecha_resolucion, r.id) < (?::timestamptz, ?)', [$cursor['f'], $cursor['id']]);
            }

            // se pide una fila de mas para saber si hay otra pagina
            $filas = $query->limit($limite + 1)->get();
            $hayMas = $filas->count() > $limite;
            $filas = $filas->take($limite);

            if ($hayMas) {
                $ultimo = $filas->last();
                $dataReturn["next_cursor"] = CursorService::encode($ultimo->fecha_resolucion, $ultimo->id);
            }

            // gastos de las rendiciones de la pagina en una sola consulta
            $gastos = $this->getGastosPorRendicion($conn, $filas->pluck('id')->all());

            // copia del flujo de cada rendicion (rendicion_aprobador) ordenada por orden
            $aprobadores = $this->getAprobadoresPorRendicion($conn, $filas->pluck('id')->all());

            // mismo formato que getAprobaciones + fecha_resolucion del paso del usuario
            $dataReturn["rendiciones"] = $filas->map(fn ($r) => $this->formatAprobacion($r, $gastos) + [
                "fecha_resolucion" => $r->fecha_resolucion,
                "aprobadores" => $aprobadores->get($r->id, []),
            ])->values()->all();
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('getAprobacionesRevisadas: '.$e->getMessage());
            $dataReturn["status"] = 500;
            $dataReturn["message"] = "No fue posible obtener las rendiciones revisadas";
        }

        return $dataReturn;
    }

    // $fk_uss es el id de user_system_core (el aprobador)
    // una rendicion que el usuario ve en getAprobaciones (pendiente: enviada y le toca)
    // o en getAprobacionesRevisadas (enviada, aprobada, rechazada o pagada con su paso resuelto)
    // mismo formato que ambas; fecha_resolucion es null si su paso aun no se resuelve
    // 404 en cualquier otro caso: no existe, no es aprobador, esta en borrador o aun no le toca
    // no se filtra por politica activa
    public function getAprobacion($fk_uss, $idRendicion){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "status" => 404,
            "rendicion" => null,
        ];

        try {
            $conn = DB::connection("pgsql");

            $rendicion = $this->queryAprobaciones($conn)
                ->join('rediciones.rendicion_aprobador as ra', function ($join) use ($fk_uss) {
                    $join->on('ra.fk_rendicion', '=', 'r.id')
                        ->where('ra.fk_uss', '=', $fk_uss);
                })
                ->addSelect('ra.fecha_resolucion')
                ->where('r.id', $idRendicion)
                ->where(function ($q) {
                    // revisada: el usuario resolvio su paso (no se ve en borrador)
                    $q->where(function ($q1) {
                        $q1->whereNotNull('ra.aprobado')
                            ->whereIn('r.estado', [
                                Rendicion::ESTADO_RENDICION_ENVIADA,
                                Rendicion::ESTADO_RENDICION_APROBADA,
                                Rendicion::ESTADO_RENDICION_RECHAZADA,
                                Rendicion::ESTADO_RENDICION_PAGADA,
                            ]);
                    })
                    // pendiente: enviada y le toca (no hay un aprobador anterior sin resolver)
                    ->orWhere(function ($q2) {
                        $q2->whereNull('ra.aprobado')
                            ->where('r.estado', Rendicion::ESTADO_RENDICION_ENVIADA)
                            ->whereNotExists(function ($q3) {
                                $q3->select(DB::raw(1))
                                    ->from('rediciones.rendicion_aprobador as ra2')
                                    ->whereColumn('ra2.fk_rendicion', 'ra.fk_rendicion')
                                    ->whereNull('ra2.aprobado')
                                    ->whereColumn('ra2.orden', '<', 'ra.orden');
                            });
                    });
                })
                ->first();

            if (!$rendicion) {
                $dataReturn["message"] = "La rendición no está disponible";
                return $dataReturn;
            }

            $gastos = $this->getGastosPorRendicion($conn, [$rendicion->id]);
            $aprobadores = $this->getAprobadoresPorRendicion($conn, [$rendicion->id]);

            $dataReturn["rendicion"] = $this->formatAprobacion($rendicion, $gastos) + [
                "fecha_resolucion" => $rendicion->fecha_resolucion,
                "aprobadores" => $aprobadores->get($rendicion->id, []),
            ];
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('getAprobacion: '.$e->getMessage());
            $dataReturn["status"] = 500;
            $dataReturn["message"] = "No fue posible obtener la rendición";
        }

        return $dataReturn;
    }

    // $fk_uss es el id de user_system_core (el aprobador)
    // puede ver el comprobante si participa en la aprobacion de la rendicion del gasto
    // (tiene una fila en rendicion_aprobador; no importa el orden ni si ya resolvio)
    // no puede si la rendicion esta en borrador (vino de un rechazo y el rendidor la esta corrigiendo)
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
                ->where('g.id', $idGasto)
                ->first([
                    'g.id',
                    'g.fk_tipo_gasto',
                    'r.id as id_rendicion',
                    'r.estado',
                ]);

            if (!$gasto) {
                $dataReturn["message"] = "El gasto no existe o no pertenece a una rendición";
                return $dataReturn;
            }

            // un borrador que vino de un rechazo conserva la copia del flujo, pero el rendidor lo esta corrigiendo
            if ($gasto->estado === Rendicion::ESTADO_RENDICION_BORRADOR) {
                $dataReturn["message"] = "No tiene permiso para ver este comprobante";
                return $dataReturn;
            }

            $participa = $conn->table('rediciones.rendicion_aprobador')
                ->where('fk_rendicion', $gasto->id_rendicion)
                ->where('fk_uss', $fk_uss)
                ->exists();

            if (!$participa) {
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
    // aprueba el paso del usuario en una rendicion enviada; la aprobacion es secuencial segun rendicion_aprobador
    // solo aprueba el aprobador al que le toca (menor orden con aprobado null); su fila queda aprobado true y fecha_resolucion
    // si era el ultimo, la rendicion pasa a aprobada con fecha_aprobado; si no, sigue enviada y se notifica al siguiente
    // los gastos no cambian (siguen en_rendicion hasta el pago)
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

            // indica si con esta aprobacion la rendicion quedo aprobada (era el ultimo aprobador)
            $final = false;

            // la transaccion retorna null si todo salio bien, o un string con el mensaje de error de negocio
            $error = $conn->transaction(function () use ($conn, $fk_uss, $idRendicion, &$final) {

                // se bloquea solo la fila de la rendicion para que no se apruebe o rechace a la vez desde otro dispositivo
                $rendicion = $conn->table('rediciones.rendicion as r')
                    ->join('rediciones.rendidor_politica as rp', 'rp.id', '=', 'r.fk_rendidor')
                    ->where('r.id', $idRendicion)
                    ->lock('for update of r')
                    ->first([
                        'r.id',
                        'r.estado',
                        'rp.fk_uss',
                    ]);

                if (!$rendicion) {
                    return "La rendición no está disponible";
                }

                if ($rendicion->estado !== Rendicion::ESTADO_RENDICION_ENVIADA) {
                    return "La rendición ya no está pendiente de aprobación";
                }

                // respaldo: el envio valida que el rendidor no este en el flujo
                /*
                if ((int) $rendicion->fk_uss === (int) $fk_uss) {
                    return "No puede aprobar su propia rendición";
                }
                */

                $aprobadores = $conn->table('rediciones.rendicion_aprobador')
                    ->where('fk_rendicion', $idRendicion)
                    ->orderBy('orden')
                    ->lockForUpdate()
                    ->get(['id', 'fk_uss', 'aprobado']);

                // le toca al de menor orden sin resolver
                $actual = $aprobadores->first(fn ($a) => $a->aprobado === null);

                if (!$actual) {
                    return "La rendición no tiene aprobadores pendientes";
                }

                if ((int) $actual->fk_uss !== (int) $fk_uss) {
                    return "No tiene permiso para aprobar esta rendición";
                }

                $conn->table('rediciones.rendicion_aprobador')
                    ->where('id', $actual->id)
                    ->update([
                        'aprobado'         => true,
                        'fecha_resolucion' => now(),
                    ]);

                // si no quedan aprobadores sin resolver, la rendicion queda aprobada
                $final = $aprobadores->filter(fn ($a) => $a->aprobado === null && (int) $a->id !== (int) $actual->id)->isEmpty();

                if ($final) {
                    $conn->table('rediciones.rendicion')
                        ->where('id', $idRendicion)
                        ->update([
                            'estado'         => Rendicion::ESTADO_RENDICION_APROBADA,
                            'fecha_aprobado' => now(),
                        ]);
                }

                return null;
            });

            if (is_string($error)) {
                $dataReturn["message"] = $error;
                return $dataReturn;
            }

            // fuera de la transaccion: solo se notifica si la aprobacion quedo guardada
            // ultimo aprobador: al rendidor; si no, al siguiente aprobador
            if ($final) {
                (new NotificacionGasto)->rendicionAprobada($idRendicion);
            } else {
                (new NotificacionGasto)->rendicionEnviada($idRendicion);
            }

            $rendicion = $this->queryAprobaciones($conn)
                ->where('r.id', $idRendicion)
                ->first();

            $gastos = $this->getGastosPorRendicion($conn, [$idRendicion]);

            // copia del flujo ya con la fila del usuario resuelta
            $aprobadores = $this->getAprobadoresPorRendicion($conn, [$idRendicion]);

            $dataReturn["rendicion"] = $this->formatAprobacion($rendicion, $gastos) + [
                "aprobadores" => $aprobadores->get($idRendicion, []),
            ];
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
    // rechaza una rendicion enviada; solo rechaza el aprobador al que le toca (menor orden con aprobado null)
    // su fila queda aprobado false y fecha_resolucion; los aprobadores siguientes quedan sin resolver
    // la rendicion pasa a rechazada con fecha_rechazo y motivo_rechazo (sin espacios al inicio ni al final; obligatorio)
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
                    ->where('r.id', $idRendicion)
                    ->lock('for update of r')
                    ->first([
                        'r.id',
                        'r.estado',
                    ]);

                if (!$rendicion) {
                    return "La rendición no está disponible";
                }

                if ($rendicion->estado !== Rendicion::ESTADO_RENDICION_ENVIADA) {
                    return "La rendición ya no está pendiente de aprobación";
                }

                $aprobadores = $conn->table('rediciones.rendicion_aprobador')
                    ->where('fk_rendicion', $idRendicion)
                    ->orderBy('orden')
                    ->lockForUpdate()
                    ->get(['id', 'fk_uss', 'aprobado']);

                // le toca al de menor orden sin resolver
                $actual = $aprobadores->first(fn ($a) => $a->aprobado === null);

                if (!$actual) {
                    return "La rendición no tiene aprobadores pendientes";
                }

                if ((int) $actual->fk_uss !== (int) $fk_uss) {
                    return "No tiene permiso para rechazar esta rendición";
                }

                $conn->table('rediciones.rendicion_aprobador')
                    ->where('id', $actual->id)
                    ->update([
                        'aprobado'         => false,
                        'fecha_resolucion' => now(),
                    ]);

                $conn->table('rediciones.rendicion')
                    ->where('id', $idRendicion)
                    ->update([
                        'estado'         => Rendicion::ESTADO_RENDICION_RECHAZADA,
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

            // copia del flujo ya con la fila del usuario resuelta
            $aprobadores = $this->getAprobadoresPorRendicion($conn, [$idRendicion]);

            $dataReturn["rendicion"] = $this->formatAprobacion($rendicion, $gastos) + [
                "aprobadores" => $aprobadores->get($idRendicion, []),
            ];
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('rechazarRendicion: '.$e->getMessage());
            $dataReturn["status"] = 500;
            $dataReturn["message"] = "No fue posible rechazar la rendición";
        }

        return $dataReturn;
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

    // retorna la copia del flujo (rendicion_aprobador) con nombre y email del aprobador,
    // ordenada por orden y agrupada por id de rendicion
    // $idsRendicion ya vienen restringidos a las rendiciones del aprobador
    private function getAprobadoresPorRendicion($conn, $idsRendicion){

        if (empty($idsRendicion)) {
            return collect();
        }

        $users = config('danielCore.tables.users');

        return $conn->table('rediciones.rendicion_aprobador as ra')
            ->join("$users as u", 'u.id', '=', 'ra.fk_uss')
            ->whereIn('ra.fk_rendicion', $idsRendicion)
            ->orderBy('ra.fk_rendicion')
            ->orderBy('ra.orden')
            ->get([
                'ra.id',
                'ra.fk_rendicion',
                'ra.fk_uss',
                'u.nombre',
                'u.email',
                'ra.orden',
                'ra.aprobado',
                'ra.fecha_resolucion',
            ])
            ->groupBy('fk_rendicion')
            ->map(fn ($lista) => $lista->map(fn ($a) => [
                "id" => $a->id,
                "fk_uss" => $a->fk_uss,
                "nombre" => $a->nombre,
                "email" => $a->email,
                "orden" => $a->orden,
                "aprobado" => $a->aprobado,
                "fecha_resolucion" => $a->fecha_resolucion,
            ])->values()->all());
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
            "fecha_revision" => $r->fecha_revision,
            "rendidor" => [
                "nombre" => $r->rendidor_nombre,
                "email" => $r->rendidor_email,
            ],
            "gastos" => $gastos->get($r->id, []),
        ];
    }

}
