<?php

namespace App\Models\AppOc;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;


class Notification extends Model
{
    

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
