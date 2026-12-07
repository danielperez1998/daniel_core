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

    // al aprobador al que le toca: menor orden sin resolver en rendicion_aprobador
    // se usa al enviar (el primero) y tras una aprobacion intermedia (el siguiente)
    public function rendicionEnviada($idRendicion){
        try {
            $r = $this->getRendicion($idRendicion);
            if (!$r) {
                return;
            }

            $aprobador = DB::connection("pgsql")
                ->table('rediciones.rendicion_aprobador')
                ->where('fk_rendicion', $idRendicion)
                ->whereNull('aprobado')
                ->orderBy('orden')
                ->value('fk_uss');

            if ($aprobador === null) {
                Log::warning('NotificacionGasto::rendicionEnviada: la rendicion no tiene aprobadores pendientes', [
                    'id_rendicion' => $idRendicion,
                ]);
                return;
            }

            $cuerpo = $r->rendidor_nombre . "\n" . $this->getTotal($idRendicion);

            (new Notificacion)->registrar((int) $aprobador, self::APP, 'Nueva rendición por aprobar', $cuerpo, ["tipo" => "new_aprobar", "id_rendicion" => (string) $idRendicion]);

        } catch (\Throwable $e) {
            Log::warning('NotificacionGasto::rendicionEnviada: '.$e->getMessage(), ['id_rendicion' => $idRendicion]);
        }
    }

    // easter egg: copia de rendicionEnviada, solo si la rendicion esta enviada
    // al aprobador al que le toca: menor orden sin resolver en rendicion_aprobador
    public function recordarAprobador($idRendicion){
        try {
            $r = $this->getRendicion($idRendicion);
            if (!$r) {
                return;
            }

            if ($r->estado !== Rendicion::ESTADO_RENDICION_ENVIADA) {
                return;
            }

            $aprobador = DB::connection("pgsql")
                ->table('rediciones.rendicion_aprobador')
                ->where('fk_rendicion', $idRendicion)
                ->whereNull('aprobado')
                ->orderBy('orden')
                ->value('fk_uss');

            if ($aprobador === null) {
                Log::warning('NotificacionGasto::recordarAprobador: la rendicion no tiene aprobadores pendientes', [
                    'id_rendicion' => $idRendicion,
                ]);
                return;
            }

            $cuerpo = $r->rendidor_nombre . "\n" . $this->getTotal($idRendicion);

            (new Notificacion)->registrar((int) $aprobador, self::APP, 'Nueva rendición por aprobar', $cuerpo, ["tipo" => "new_aprobar", "id_rendicion" => (string) $idRendicion]);

        } catch (\Throwable $e) {
            Log::warning('NotificacionGasto::recordarAprobador: '.$e->getMessage(), ['id_rendicion' => $idRendicion]);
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
            ->join("$users as u", 'u.id', '=', 'rp.fk_uss')
            ->where('r.id', $idRendicion)
            ->first([
                'r.id',
                'r.descripcion',
                'r.motivo_rechazo',
                'r.estado',
                'rp.fk_uss as fk_rendidor_uss',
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
