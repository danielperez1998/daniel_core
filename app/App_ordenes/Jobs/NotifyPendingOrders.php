<?php

namespace App\App_ordenes\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

use App\Core\Models\Usuario;
use App\App_ordenes\Models\Oc;


use App\App_ordenes\Jobs\SendPendingOrders;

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
        logger()->info("llego1");
        \Log::info("llego1");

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

            $actions = $modelUsuario->getActions($user->id);
            if (!in_array(1, array_column($actions, 'id'))) {// id de la accion
                continue;
            }

            $ocs = $modelOc->getOc($user->fk_externo,false);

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
