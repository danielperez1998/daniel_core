<?php

namespace App\Models\DanielCore;


use Illuminate\Support\Facades\Auth;

use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Log;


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


    public function MaestrosLoginValidate($data,$origin){
        //logica de validacion con el usuario externo
        // se puede auto agregar aqui si hace falta o tirar a fuera
        Log::info("maestro");
        $conn = DB::connection("sqlsrv");
        $userExterno = $conn->table('usuario')
            ->where(function ($q) use ($data) {
                $q->where('login_usuario', $data["login"])
                    ->orWhere('mail_usuario', $data["login"]);
            })
            ->where('bloqueado', 0)
            ->first();

        if($userExterno){
            $shaPass = hash('sha256', $data["pass"]);
            $dbPass = bin2hex($userExterno->password_usuario);

            if( strcasecmp($shaPass, $dbPass) === 0 ){

                try {
                    $connPg = DB::connection("pgsql");

                    $user = $connPg->transaction(function () use ($connPg,$data,$origin,$userExterno){
                        $userInterno = Usuario::
                            where("fk_origin",$origin->id) 
                            ->where("fk_externo",$userExterno->idusuario)
                            ->get()
                            ->first();
                        
                        if($userInterno){
                            return $userInterno;
                        }else{
                            
                            $connPg->table("user_system_core")->insertOrIgnore([
                                "fk_origin" => $origin->id,
                                "fk_externo" => $userExterno->idusuario,
                                "nombre" => $userExterno->nombre_usuario,
                                "login" => $userExterno->login_usuario,
                                "email" => $userExterno->mail_usuario,
                                "local" => false,
                            ]);

                            $userInterno = Usuario::
                                where("fk_origin",$origin->id) 
                                ->where("fk_externo",$userExterno->idusuario)
                                ->get()
                                ->first();
                            
                        }
                        return $userInterno;
                    });
                    return $user;
                }catch (\Throwable $e) {
                    $mensaje = $e->getMessage();
                    Log::info($mensaje);
                }
            }
        }
        return null;
    }
    public function localLoginValidate($data){

        $user = Usuario::where(function ($q) use ($data) {
                $q->where('login', $data["login"])
                    ->orWhere('email', $data["login"]);
            })
            ->where('fk_origin', $data["origen"])
            ->first();

        if($user){
            $shaPass = hash('sha256', $data["pass"]);
            $dbPass = bin2hex($user->pass);

            if( strcasecmp($shaPass, $dbPass) === 0 ){
                return $user;
            }        
        }
        return null;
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
            ->where("fk_user",$idUss)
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
