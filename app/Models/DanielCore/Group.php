<?php

namespace App\Models\DanielCore;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Group extends Model
{
    //
    protected $table;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->table = config('danielCore.tables.groups');
    }    

    public function users()
    {
        return $this->belongsToMany(
            Usuario::class,
            config('danielCore.tables.user_group'),
            'fk_group',
            'fk_user'
        );
    }

    public function getAllGroup(){
        
        $group = config('danielCore.tables.groups');
        //$origin = config('danielCore.tables.user_origin');
        //->join($origin,"$origin.id","$users.fk_origin")
        $origin = config('danielCore.tables.user_origin');
        $allGroup = DB::table($group)
            ->select(
                "$group.*",
                "$origin.nombre as nombre_origin" 
            )
            ->join("$origin","$group.fk_origin","$origin.id")
            ->get();

        return $allGroup;
    }    
}
