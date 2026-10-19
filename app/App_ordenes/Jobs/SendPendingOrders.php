<?php

namespace App\App_ordenes\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;


use App\App_ordenes\Models\Oc;
use App\App_ordenes\Models\Notification;

use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Laravel\Firebase\Facades\Firebase;


class SendPendingOrders implements ShouldQueue
{
    use Queueable;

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
        $modelNotify = new Notification();

        $orders = $modelOc->getOrdersNotNotified(
            $orders,
            $user->id
        );

        if(count($orders) > 0){
            
            $arrSave = [];
            $arrNotify = [];

            $valAlguna = false;
            
            foreach($orders as $orden){

                $arrSave []= [
                    "id_oc" => $orden["id"],
                    "fk_user" => $user->id,
                ];

                $notify = [];

                foreach ($user->dispositivos as $disp) {

                    if (!in_array($disp->plataforma, ['android', 'ios'])) {
                        continue;
                    }

                    try {
                        $titulo = 'Nueva Orden';
                        $cuerpo = $orden['proveedor'] . "\n" .
                                $orden['moneda'] . ' ' .
                                $this->formatearMonto($orden['monto']);

                        $message = CloudMessage::new()
                            ->withToken($disp->token)
                            ->withNotification([
                                'title' => $titulo,
                                'body'  => $cuerpo,
                            ])
                            // Android (opcional, pero recomendable)
                            ->withAndroidConfig([
                                'priority' => 'high',
                            ])
                            // iOS
                            ->withApnsConfig([
                                'headers' => [
                                    'apns-priority' => '10',
                                ],
                                'payload' => [
                                    'aps' => [
                                        'sound' => 'default',
                                    ],
                                ],
                            ]);

                        Firebase::messaging()->send($message);

                        $notify["title"]     = $titulo;
                        $notify["fk_user"]   = $user->id;
                        $notify["body"]      = $cuerpo;
                        $notify["fecha_utc"] = now()->utc();

                        $valAlguna = true;

                    } catch (\Throwable $e) {
                        $error = $e->getMessage();

                        \Log::warning('No se pudo enviar notificación FCM', [
                            'error'      => $error,
                            'plataforma' => $disp->plataforma,
                            'token'      => $disp->token,
                        ]);

                        if (str_contains($error, 'NotRegistered') || str_contains($error, 'UNREGISTERED')) {
                            $modelNotify->eliminarDispositivo($disp->id);
                        }
                    }
                }

                if (!empty($notify)) {
                    $arrNotify[] = $notify;
                }

            }
            
            if($valAlguna){
                if (!empty($arrSave)) {
                    $modelOc->saveOrderNotified($arrSave);
                }
    
                if (!empty($arrNotify)) {
                    $modelOc->saveNotify($arrNotify);
                }
            }
            

        }
        /*

        */       

    }

    private function formatearMonto($monto){
        if (!is_numeric($monto)) {
            return $monto;
        }

        return number_format((float) $monto, 0, ',', '.');
    }

}
