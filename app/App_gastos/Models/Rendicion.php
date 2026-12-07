<?php

namespace App\App_gastos\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

use App\App_gastos\Service\CursorService;

class Rendicion extends Model
{
    const ESTADO_RENDICION_BORRADOR  = 'borrador';
    const ESTADO_RENDICION_ENVIADA   = 'enviada';
    const ESTADO_RENDICION_APROBADA  = 'aprobada';
    const ESTADO_RENDICION_RECHAZADA = 'rechazada';
    const ESTADO_RENDICION_PAGADA    = 'pagada';

    // tamano maximo de pagina del historial (getRendicionesPagadas)
    const MAX_POR_PAGINA = 20;

    // $fk_uss es el id de user_system_core
    // activas: borrador, enviada, aprobada y rechazada; las pagadas van en getRendicionesPagadas
    public function getRendiciones($fk_uss){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "activas" => [],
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

            // gastos de todas las rendiciones en una sola consulta, agrupados por rendicion
            $gastos = $this->getGastosPorRendicion($conn, $fk_uss, $activas->pluck('id')->all());
            $aprobadores = $this->getAprobadoresPorRendicion($conn, $activas->pluck('id')->all());

            $dataReturn["activas"] = $activas->map(fn ($r) => $this->formatRendicion($r, $gastos, $aprobadores))->values()->all();
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('getRendiciones: '.$e->getMessage());
            $dataReturn["message"] = "No fue posible obtener las rendiciones";
        }

        return $dataReturn;
    }

    // $fk_uss es el id de user_system_core
    // $datos ya viene validado en formato por el controlador (cursor y limite opcionales)
    // historial de rendiciones pagadas paginado por cursor (scroll infinito); orden fecha desc, id desc
    // next_cursor es null si no hay mas paginas
    public function getRendicionesPagadas($fk_uss, $datos){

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

            $query = $this->queryRendiciones($conn, $fk_uss)
                ->where('r.estado', self::ESTADO_RENDICION_PAGADA);

            if ($cursor !== null) {
                $query->whereRaw('(r.fecha, r.id) < (?::timestamptz, ?)', [$cursor['f'], $cursor['id']]);
            }

            // se pide una fila de mas para saber si hay otra pagina
            $filas = $query->limit($limite + 1)->get();
            $hayMas = $filas->count() > $limite;
            $filas = $filas->take($limite);

            if ($hayMas) {
                $ultimo = $filas->last();
                $dataReturn["next_cursor"] = CursorService::encode($ultimo->fecha, $ultimo->id);
            }

            // gastos de las rendiciones de la pagina en una sola consulta
            $gastos = $this->getGastosPorRendicion($conn, $fk_uss, $filas->pluck('id')->all());
            $aprobadores = $this->getAprobadoresPorRendicion($conn, $filas->pluck('id')->all());

            $dataReturn["rendiciones"] = $filas->map(fn ($r) => $this->formatRendicion($r, $gastos, $aprobadores))->values()->all();
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('getRendicionesPagadas: '.$e->getMessage());
            $dataReturn["status"] = 500;
            $dataReturn["message"] = "No fue posible obtener las rendiciones pagadas";
        }

        return $dataReturn;
    }

    // $fk_uss es el id de user_system_core
    // una rendicion del usuario en cualquier estado, con el mismo formato que getRendiciones
    // 404 si no existe o no es del usuario
    public function getRendicion($fk_uss, $idRendicion){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "status" => 404,
            "rendicion" => null,
        ];

        try {
            $conn = DB::connection("pgsql");

            $rendicion = $this->queryRendiciones($conn, $fk_uss)
                ->where('r.id', $idRendicion)
                ->first();

            if (!$rendicion) {
                $dataReturn["message"] = "La rendición no está disponible";
                return $dataReturn;
            }

            $gastos = $this->getGastosPorRendicion($conn, $fk_uss, [$rendicion->id]);
            $aprobadores = $this->getAprobadoresPorRendicion($conn, [$rendicion->id]);

            $dataReturn["rendicion"] = $this->formatRendicion($rendicion, $gastos, $aprobadores);
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('getRendicion: '.$e->getMessage());
            $dataReturn["status"] = 500;
            $dataReturn["message"] = "No fue posible obtener la rendición";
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
            $aprobadores = $this->getAprobadoresPorRendicion($conn, [$resultado]);

            $dataReturn["rendicion"] = $this->formatRendicion($rendicion, $gastos, $aprobadores);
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
            $aprobadores = $this->getAprobadoresPorRendicion($conn, [$idRendicion]);

            $dataReturn["rendicion"] = $this->formatRendicion($rendicion, $gastos, $aprobadores);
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
            $aprobadores = $this->getAprobadoresPorRendicion($conn, [$idRendicion]);

            $dataReturn["rendicion"] = $this->formatRendicion($rendicion, $gastos, $aprobadores);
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
    // la politica debe tener un flujo con al menos un aprobador; al enviar se copia el flujo a rendicion_aprobador
    // (renumerado 1..n); al reenviar tras un rechazo se borra la copia anterior y se copia el flujo vigente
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
                        'r.id', 'r.estado', 'r.fk_rendidor', 'r.descripcion', 'rp.activo', 'rp.fk_uss', 'p.activa',
                        'p.fk_flujo',
                    ]);

                if (!$rendicion) {
                    return "La rendición no está disponible";
                }

                if ($rendicion->estado !== self::ESTADO_RENDICION_BORRADOR) {
                    return "La rendición ya no está en borrador";
                }

                if ($rendicion->descripcion === null || trim($rendicion->descripcion) === '') {
                    return "Ingresa una descripción antes de enviar";
                }

                // eliminacion pasiva: relacion o politica inactiva no permite enviar
                if (!$rendicion->activo || !$rendicion->activa) {
                    return "La política seleccionada no está disponible";
                }

                $gastos = $conn->table('rediciones.gasto')
                    ->where('fk_rendicion', $idRendicion)
                    ->lockForUpdate()
                    ->get(['id', 'fk_rendidor', 'estado', 'fk_empresa', 'fk_moneda']);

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

                // la politica debe tener un flujo con al menos un aprobador
                if ($rendicion->fk_flujo === null) {
                    return "La política no tiene un flujo de aprobación configurado";
                }

                $aprobadores = $conn->table('rediciones.flujo_aprobador')
                    ->where('fk_flujo', $rendicion->fk_flujo)
                    ->orderBy('orden')
                    ->orderBy('id')
                    ->get(['fk_uss']);

                if ($aprobadores->isEmpty()) {
                    return "La política no tiene un flujo de aprobación configurado";
                }

                // respaldo: el rendidor no puede ser aprobador de su propia rendicion
                // TEMPORALMENTE comentado para pruebas
                // if ($aprobadores->contains(fn ($a) => (int) $a->fk_uss === (int) $rendicion->fk_uss)) {
                //     return "No puedes ser aprobador de tu propia rendición";
                // }

                // copia del flujo: se borra la de un envio anterior y se copia el flujo vigente
                // el orden se renumera 1..n por si el flujo tiene saltos
                $conn->table('rediciones.rendicion_aprobador')
                    ->where('fk_rendicion', $idRendicion)
                    ->delete();

                $conn->table('rediciones.rendicion_aprobador')->insert(
                    $aprobadores->values()->map(fn ($a, $i) => [
                        'fk_rendicion'     => $idRendicion,
                        'fk_uss'           => (int) $a->fk_uss,
                        'orden'            => $i + 1,
                        'aprobado'         => null,
                        'fecha_resolucion' => null,
                    ])->all()
                );

                // se limpian los datos de un rechazo anterior; la fecha de la rendicion no cambia
                // fecha_envio guarda el ultimo envio (se sobrescribe al reenviar tras un rechazo)
                $conn->table('rediciones.rendicion')
                    ->where('id', $idRendicion)
                    ->update([
                        'estado'         => self::ESTADO_RENDICION_ENVIADA,
                        'fecha_envio'    => now(),
                        'motivo_rechazo' => null,
                        'fecha_rechazo'  => null,
                    ]);

                return null;
            });

            if (is_string($error)) {
                $dataReturn["message"] = $error;
                return $dataReturn;
            }

            // fuera de la transaccion: solo se notifica si el envio quedo guardado
            (new NotificacionGasto)->rendicionEnviada($idRendicion);

            $rendicion = $this->queryRendiciones($conn, $fk_uss)
                ->where('r.id', $idRendicion)
                ->first();

            $gastos = $this->getGastosPorRendicion($conn, $fk_uss, [$idRendicion]);
            $aprobadores = $this->getAprobadoresPorRendicion($conn, [$idRendicion]);

            $dataReturn["rendicion"] = $this->formatRendicion($rendicion, $gastos, $aprobadores);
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
    // se conserva la copia del flujo en rendicion_aprobador (el rendidor ve quien rechazo junto al motivo);
    // en borrador los aprobadores no ven la rendicion ni sus comprobantes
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

                // se conserva la copia del flujo del envio rechazado; al reenviar se reemplaza por el flujo vigente
                $conn->table('rediciones.rendicion')
                    ->where('id', $idRendicion)
                    ->update([
                        'estado' => self::ESTADO_RENDICION_BORRADOR,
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
            $aprobadores = $this->getAprobadoresPorRendicion($conn, [$idRendicion]);

            $dataReturn["rendicion"] = $this->formatRendicion($rendicion, $gastos, $aprobadores);
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('corregirRendicion: '.$e->getMessage());
            $dataReturn["status"] = 500;
            $dataReturn["message"] = "No fue posible corregir la rendición";
        }

        return $dataReturn;
    }

    // $fk_uss es el id de user_system_core
    // $datos ya viene validado en formato por el controlador; aqui se validan las reglas de negocio
    // elimina una rendicion en borrador o rechazada y sus gastos vuelven a sin rendir
    // tambien borra su copia del flujo en rendicion_aprobador (la tiene una rechazada o un borrador que vino de un rechazo)
    // no se valida que la politica o la relacion rendidor_politica esten activas: se debe poder liberar sus gastos
    public function eliminarRendicion($fk_uss, $datos){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "status" => 422,
            "id_rendicion" => null,
        ];

        try {
            $conn = DB::connection("pgsql");

            $idRendicion = (int) $datos['id_rendicion'];

            // la transaccion retorna null si todo salio bien, o un string con el mensaje de error de negocio
            $error = $conn->transaction(function () use ($conn, $fk_uss, $idRendicion) {

                // se bloquea primero la rendicion y despues sus gastos, en el mismo orden que los demas endpoints
                $rendicion = $conn->table('rediciones.rendicion as r')
                    ->join('rediciones.rendidor_politica as rp', 'rp.id', '=', 'r.fk_rendidor')
                    ->where('r.id', $idRendicion)
                    ->where('rp.fk_uss', $fk_uss)
                    ->lock('for update of r')
                    ->first(['r.id', 'r.estado']);

                if (!$rendicion) {
                    return "La rendición no está disponible";
                }

                if (!in_array($rendicion->estado, [self::ESTADO_RENDICION_BORRADOR, self::ESTADO_RENDICION_RECHAZADA], true)) {
                    return "Solo se pueden eliminar rendiciones en borrador o rechazadas";
                }

                $conn->table('rediciones.gasto')
                    ->where('fk_rendicion', $idRendicion)
                    ->lockForUpdate()
                    ->get(['id']);

                $conn->table('rediciones.gasto')
                    ->where('fk_rendicion', $idRendicion)
                    ->update([
                        'fk_rendicion' => null,
                        'estado'       => Gasto::ESTADO_GASTO_SIN_RENDIR,
                    ]);

                // la copia del flujo se borra antes que la rendicion (fk de rendicion_aprobador)
                $conn->table('rediciones.rendicion_aprobador')
                    ->where('fk_rendicion', $idRendicion)
                    ->delete();

                $conn->table('rediciones.rendicion')
                    ->where('id', $idRendicion)
                    ->delete();

                return null;
            });

            if (is_string($error)) {
                $dataReturn["message"] = $error;
                return $dataReturn;
            }

            $dataReturn["id_rendicion"] = $idRendicion;
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('eliminarRendicion: '.$e->getMessage());
            $dataReturn["status"] = 500;
            $dataReturn["message"] = "No fue posible eliminar la rendición";
        }

        return $dataReturn;
    }

    // $fk_uss es el id de user_system_core
    // $datos ya viene validado en formato por el controlador; aqui se validan las reglas de negocio
    // guarda la descripcion de una rendicion en borrador (sin espacios al inicio ni al final; vacia se guarda null)
    // no se revisa si la politica esta activa: la descripcion no afecta los gastos y enviar ya bloquea una politica inactiva
    public function editarDescripcionRendicion($fk_uss, $datos){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "status" => 422,
            "rendicion" => null,
        ];

        try {
            $conn = DB::connection("pgsql");

            $idRendicion = (int) $datos['id_rendicion'];
            $descripcion = trim((string) ($datos['descripcion'] ?? ''));
            $descripcion = $descripcion === '' ? null : $descripcion;

            // la transaccion retorna null si todo salio bien, o un string con el mensaje de error de negocio
            $error = $conn->transaction(function () use ($conn, $fk_uss, $idRendicion, $descripcion) {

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

                $conn->table('rediciones.rendicion')
                    ->where('id', $idRendicion)
                    ->update([
                        'descripcion' => $descripcion,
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
            $aprobadores = $this->getAprobadoresPorRendicion($conn, [$idRendicion]);

            $dataReturn["rendicion"] = $this->formatRendicion($rendicion, $gastos, $aprobadores);
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('editarDescripcionRendicion: '.$e->getMessage());
            $dataReturn["status"] = 500;
            $dataReturn["message"] = "No fue posible guardar la descripción";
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
                'r.fecha_envio',
                'r.fecha_aprobado',
                'r.fecha_rechazo',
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

    // retorna la copia del flujo (rendicion_aprobador) con nombre y email del aprobador,
    // ordenada por orden y agrupada por id de rendicion (un borrador nuevo no tiene copia: queda []; uno que vino de un rechazo trae el flujo rechazado)
    // $idsRendicion ya vienen restringidos a las rendiciones del usuario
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

    private function formatRendicion($r, $gastos, $aprobadores){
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
            "fecha_aprobado" => $r->fecha_aprobado,
            "fecha_rechazo" => $r->fecha_rechazo,
            "gastos" => $gastos->get($r->id, []),
            "aprobadores" => $aprobadores->get($r->id, []),
        ];
    }

}
