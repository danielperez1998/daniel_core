<?php

namespace App\App_ordenes\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;


class Notification extends Model
{
    
    public function eliminarDispositivo($id){
        $disp = config('danielCore.tables.dispositivos');
        DB::table("$disp")
            ->where("$disp.id",$id)
            ->delete();
    }

    public function getNotificaciones($lastId,$fk_user)
    {
        $notify = DB::table('notificaciones')
        ->where('fk_user', $fk_user)
        ->where('id', '>', $lastId)
        ->orderBy('id', 'asc')
        ->get();

        return $notify;
    }

}
