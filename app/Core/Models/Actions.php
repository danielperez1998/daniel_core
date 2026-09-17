<?php

namespace App\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Actions extends Model
{
    //
    public function getAllActions(){
        $action = config('danielCore.tables.actions');

        $actions = DB::table($action)
            ->select("$action.*")
            ->get();
            
        return $actions;
    }



}
