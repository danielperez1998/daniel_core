<?php

namespace App\App_ordenes\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;


use App\App_ordenes\Models\Oc;
use App\Core\Models\Notificacion;


class SendPendingOrders implements ShouldQueue
{
    use Queueable;

    // app movil a la que llegan las notificaciones de ordenes
    private const APP = 'aprobaciones_gv';

    public $data;
    /**
     * Create a new job instance.
     */
    public function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {

        $user = $this->data['user'];
        $orders = $this->data['orders'];

        $modelOc = new Oc();
        $modelNotificacion = new Notificacion();

        $orders = $modelOc->getOrdersNotNotified(
            $orders,
            $user->id
        );

        if(count($orders) > 0){

            foreach($orders as $orden){

                // se registra primero la orden notificada; si ya existia (otro job se adelanto) no se notifica
                $insertada = $modelOc->saveOrderNotified([
                    "id_oc" => $orden["id"],
                    "fk_user" => $user->id,
                ]);

                if($insertada === 0){
                    continue;
                }

                $titulo = 'Nueva Orden';
                $cuerpo = $orden['proveedor'] . "\n" .
                        $orden['moneda'] . ' ' .
                        $this->formatearMonto($orden['monto']);

                // core registra la notificacion y se encarga de enviarla
                $modelNotificacion->registrar($user->id, self::APP, $titulo, $cuerpo, ["tipo" => "new_orden", "id_oc" => (string) $orden["id"] ]);
            }
        }

    }

    private function formatearMonto($monto){
        if (!is_numeric($monto)) {
            return $monto;
        }

        return number_format((float) $monto, 0, ',', '.');
    }

}
