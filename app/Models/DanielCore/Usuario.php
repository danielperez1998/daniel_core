<?php

namespace App\Models\DanielCore;


use Illuminate\Support\Facades\Auth;

use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Auth\User as Authenticatable;

use function PHPUnit\Framework\returnArgument;

class Usuario extends Authenticatable
{
    // Nombre real de la tabla

    protected $table;

    // Clave primaria personalizada
    protected $primaryKey = 'id';

    // Si no usás created_at / updated_at
    public $timestamps = false;
    
    // Campos que se pueden asignar masivamente
    protected $fillable = [
        'login',
        'email',
        'pass',
    ];

    protected $hidden = [
        'pass',
    ];


    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->table = config('danielCore.tables.users');
    }

    public function getMenuCore(){
        
        $menu = [];

        $menu []= [
            "texto" => "Core Home",
            "ruta" => route("coreHome"),
            "routeName" => 'coreHome',
        ];

        return $menu;
    }
    public function getMenuSistem(){
        
        $menu = [];

        $menu []= [
            "texto" => "Home",
            "ruta" => route("sistemHome"),
            "routeName" => 'sistemHome',
        ];

        return $menu;
    }


    public function getActions($idUss){

        $actions = DB::table('actions')
            ->join("user_action","actions.id","user_action.fk_action")
            ->where("user_action",$idUss)
            ->select("actions.*")
            ->get();

        $actions->transform(function ($item) {
            $item->config = $item->config ? json_decode($item->config, true) : null;
            return $item;
        });

        return $actions;

    }

    public function getOrigin($id){
        
        $origin = DB::table('user_origin')
            ->where("id",$id)
            ->select("*")
            ->get()
            ->first();

        return $origin;
    }

    public function getAllOrigin(){
        $origin = DB::table('user_origin')
            ->select("*")
            ->get();

        return $origin;        
    }

}
