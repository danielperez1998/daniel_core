<?php

namespace App\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Actions extends Model
{
    //
    public function getAllActions(){
        $action = config('danielCore.tables.actions');
        $t_system = config('danielCore.tables.systems');

        $actions = DB::table($action)
            ->join("$t_system","$t_system.id","$action.fk_system")
            ->select(
                "$action.*",
                "$t_system.nombre as sistema"                
            )
            ->get();
            
        return $actions;
    }



}
