<?php

namespace App\App_ordenes\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;


use App\App_ordenes\Models\Oc;
use App\Core\Jobs\EnviarNotificacion;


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

        $orders = $modelOc->getOrdersNotNotified(
            $orders,
            $user->id
        );

        if(count($orders) > 0){

            $arrSave = [];

            foreach($orders as $orden){

                $arrSave []= [
                    "id_oc" => $orden["id"],
                    "fk_user" => $user->id,
                ];

                $titulo = 'Nueva Orden';
                $cuerpo = $orden['proveedor'] . "\n" .
                        $orden['moneda'] . ' ' .
                        $this->formatearMonto($orden['monto']);

                // core guarda la notificacion en la bandeja y envia el push
                EnviarNotificacion::dispatch($user->id, self::APP, $titulo, $cuerpo);
            }

            $modelOc->saveOrderNotified($arrSave);
        }

    }

    private function formatearMonto($monto){
        if (!is_numeric($monto)) {
            return $monto;
        }

        return number_format((float) $monto, 0, ',', '.');
    }

}
