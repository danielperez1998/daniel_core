<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use App\Models\DanielCore\Usuario;
use App\Models\AppOc\Oc;


use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Laravel\Firebase\Facades\Firebase;

use App\Jobs\SendPendingOrders;

class NotifyPendingOrders implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $modelUsuario = new Usuario();
        $modelOc = new Oc();

        $allUser = $modelUsuario->getAllUser();

        foreach($allUser as $user){

            if($user->fk_origin != 2){
                continue;
            }
                
            if(count($user->dispositivos) == 0 ){
                continue;
            }

            $ocs = $modelOc->getOc($user->fk_externo);

            $ordenesNotify = [];
            foreach($ocs as $oc){
                $ordenesNotify [] = [
                    "id" => $oc->idordencompra,
                    "proveedor" => $oc->nombre_proveedor,
                    "monto" => $oc->monto,
                    "moneda" => $oc->moneda,
                ];
            }

            if(count($ordenesNotify) == 0){
                continue;
            }

            SendPendingOrders::dispatch([
                "user" => $user,
                "orders" => $ordenesNotify,
            ]);

        }


    }
}
