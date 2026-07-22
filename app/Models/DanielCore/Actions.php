<?php

namespace App\Models\DanielCore;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Actions extends Model
{
    //
    public function getAllActions(){
        $action = config('danielCore.tables.actions');

        $actions = DB::table( config('danielCore.tables.actions'))
            ->select(config('danielCore.tables.actions').".*")
            ->get();
            
        return $actions;
    }
}
