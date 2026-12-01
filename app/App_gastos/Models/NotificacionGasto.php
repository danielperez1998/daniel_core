<?php

namespace App\App_gastos\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

use App\Core\Models\Notificacion;

// Notificaciones push de rendiciones; Core registra la notificacion y se encarga de enviarla.
// Se llama solo despues de que la transaccion termino bien.
// Nunca lanza excepciones: si falla, se registra en el log y la accion del usuario sigue OK.
class NotificacionGasto extends Model
{
    // app movil a la que llegan las notificaciones de gastos
    private const APP = 'aprobaciones_gv';

    private const MAX_MOTIVO = 100;

    // al aprobador del nivel de la rendicion (nivel 1 -> fk_aprobador1, nivel 2 -> fk_aprobador2)
    public function rendicionEnviada($idRendicion){
        try {
            $r = $this->getRendicion($idRendicion);
            if (!$r) {
                return;
            }

            $aprobador = match ((int) $r->nivel_aprobacion) {
                Rendicion::NIVEL_APROBACION_1 => $r->fk_aprobador1,
                Rendicion::NIVEL_APROBACION_2 => $r->fk_aprobador2,
                default => null,
            };

            if ($aprobador === null) {
                Log::warning('NotificacionGasto::rendicionEnviada: la rendicion no tiene aprobador para su nivel', [
                    'id_rendicion'     => $idRendicion,
                    'nivel_aprobacion' => $r->nivel_aprobacion,
                ]);
                return;
            }

            $cuerpo = $r->rendidor_nombre . "\n" . $this->getTotal($idRendicion);

            (new Notificacion)->registrar((int) $aprobador, self::APP, 'Nueva rendición por aprobar', $cuerpo, ["tipo" => "new_aprobar", "id_rendicion" => (string) $idRendicion]);

        } catch (\Throwable $e) {
            Log::warning('NotificacionGasto::rendicionEnviada: '.$e->getMessage(), ['id_rendicion' => $idRendicion]);
        }
    }

    // al rendidor
    public function rendicionAprobada($idRendicion){
        try {
            $r = $this->getRendicion($idRendicion);
            if (!$r) {
                return;
            }

            $cuerpo = $r->descripcion . "\n" . $this->getTotal($idRendicion);

            (new Notificacion)->registrar((int) $r->fk_rendidor_uss, self::APP, 'Rendición aprobada', $cuerpo, ["tipo" => "rendicion_aprobada", "id_rendicion" => (string) $idRendicion]);

        } catch (\Throwable $e) {
            Log::warning('NotificacionGasto::rendicionAprobada: '.$e->getMessage(), ['id_rendicion' => $idRendicion]);
        }
    }

    // al rendidor
    public function rendicionRechazada($idRendicion){
        try {
            $r = $this->getRendicion($idRendicion);
            if (!$r) {
                return;
            }

            $motivo = (string) $r->motivo_rechazo;
            if (mb_strlen($motivo) > self::MAX_MOTIVO) {
                $motivo = mb_substr($motivo, 0, self::MAX_MOTIVO) . '...';
            }

            $cuerpo = $r->descripcion . "\n" . 'Motivo: ' . $motivo;

            (new Notificacion)->registrar((int) $r->fk_rendidor_uss, self::APP, 'Rendición rechazada', $cuerpo, ["tipo" => "rendicion_rechazada", "id_rendicion" => (string) $idRendicion]);

        } catch (\Throwable $e) {
            Log::warning('NotificacionGasto::rendicionRechazada: '.$e->getMessage(), ['id_rendicion' => $idRendicion]);
        }
    }

    private function getRendicion($idRendicion){

        $users = config('danielCore.tables.users');

        return DB::connection("pgsql")
            ->table('rediciones.rendicion as r')
            ->join('rediciones.rendidor_politica as rp', 'rp.id', '=', 'r.fk_rendidor')
            ->join('rediciones.politica as p', 'p.id', '=', 'rp.fk_politica')
            ->join("$users as u", 'u.id', '=', 'rp.fk_uss')
            ->where('r.id', $idRendicion)
            ->first([
                'r.id',
                'r.descripcion',
                'r.motivo_rechazo',
                'r.nivel_aprobacion',
                'rp.fk_uss as fk_rendidor_uss',
                'p.fk_aprobador1',
                'p.fk_aprobador2',
                'u.nombre as rendidor_nombre',
            ]);
    }

    // "{sigla} {monto}"; todos los gastos de la rendicion tienen la misma moneda
    private function getTotal($idRendicion){

        $total = DB::connection("pgsql")
            ->table('rediciones.gasto as g')
            ->join('rediciones.moneda as m', 'm.id', '=', 'g.fk_moneda')
            ->where('g.fk_rendicion', $idRendicion)
            ->groupBy('m.sigla')
            ->first([
                'm.sigla',
                DB::raw('sum(g.monto) as monto'),
            ]);

        if (!$total) {
            return '';
        }

        return $total->sigla . ' ' . number_format((float) $total->monto, 0, ',', '.');
    }

}
