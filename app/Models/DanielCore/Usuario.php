<?php

namespace App\Models\DanielCore;


use Illuminate\Support\Facades\Auth;

use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Log;
use App\Models\DanielCore\Group;
use Google\Rpc\RetryInfo;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\HasApiTokens;

class Usuario extends Authenticatable
{
    // Nombre real de la tabla
    use HasApiTokens;
    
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

    public function deleteFmcToken($token,$id){

        $disp = config('danielCore.tables.dispositivos');

        $connPg = DB::connection("pgsql");

        $connPg->table("$disp")
            ->where("$disp.token",$token)
            ->where("$disp.fk_user",$id)
            ->delete();
            
    }

    public function registrarTokenDispositivo($id_uss,$token,$plataforma){

        $dataReturn = [
            "val" => false,
            "message" => "",
        ];

        try {
            $connPg = DB::connection("pgsql");

            $connPg->table('dispositivos')->upsert(
                [
                    [
                        'fk_user'     => $id_uss,
                        'token'      => $token,
                        'plataforma' => $plataforma,
                        'fecha'      => DB::raw('NOW()'),
                    ]
                ],
                ['token'],
                ['fk_user', 'plataforma', 'fecha']
            );            

            $dataReturn["val"] = true;
        }catch (\Throwable $e) {
            $mensaje = $e->getMessage();
            Log::info($mensaje);
            $dataReturn["val"] = false;
            $dataReturn["message"] = $mensaje;
        }

        return $dataReturn;

    }

    public function sanctumSetSessionData($idToken,$data){

        $tokenTable = config('danielCore.tables.personal_access_tokens');

        DB::connection("pgsql")->table($tokenTable)
            ->where("id",$idToken)
            ->update(["session_data" => json_encode($data)]);
    }

    public function MaestrosLoginValidate($data,$origin){
        //logica de validacion con el usuario externo
        // se puede auto agregar aqui si hace falta

        $conn = DB::connection("sqlsrvMaestros");

        $userExterno = $conn->table('usuario')
            ->join("centro_costo","centro_costo.idcentrocosto","usuario.idcentrocosto")
            ->where(function ($q) use ($data) {
                $q->where('login_usuario', $data["login"])
                    ->orWhere('mail_usuario', $data["login"]);
            })
            ->where('bloqueado', 0)
            ->select(
                "usuario.*",
                "centro_costo.nombre_centrocosto as nombre_centrocosto",
            )
            ->first();

        if($userExterno){
            $shaPass = hash('sha256', $data["pass"]);
            $dbPass = bin2hex($userExterno->password_usuario);

            if( strcasecmp($shaPass, $dbPass) === 0 ){

                try {
                    $connPg = DB::connection("pgsql");

                    $user = $connPg->transaction(function () use ($connPg,$data,$origin,$userExterno){

                        $userInterno = Usuario::with("groups")
                            ->where("fk_origin",$origin->id) 
                            ->where("fk_externo",$userExterno->idusuario)
                            ->get()
                            ->first();
                        
                        if($userInterno){

                            return $userInterno;
                        }else{
                            
                            $connPg->table(config('danielCore.tables.users'))->insertOrIgnore([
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

                            if($userInterno){
                                //agrega grupo externo a la tabla de grupos si no existe
                                $connPg->table(config('danielCore.tables.groups'))->insertOrIgnore([
                                    "nombre" => $userExterno->nombre_centrocosto,
                                    "fk_origin" => $origin->id,
                                    "fk_externo" => $userExterno->idcentrocosto,
                                ]);

                                // obtiene el grupo insertado o existente
                                $grupo = $connPg->table(config('danielCore.tables.groups'))
                                    ->where("fk_origin",$origin->id)
                                    ->where("fk_externo",$userExterno->idcentrocosto)
                                    ->get()
                                    ->first();
                            
                                // inserta el grupo al usuario si no exite
                                $connPg->table(config('danielCore.tables.user_group'))->insertOrIgnore([
                                    "fk_user_core" => $userInterno->id,
                                    "fk_group" => $grupo->id,
                                    "fecha" =>  DB::raw("NOW()"),
                                ]);
                                
                                $userInterno->load('groups');
                            }        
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
            if (Hash::check($data['pass'], $user->pass)) {
                return $user;
            }
        }
        return null;
    }

    public function getMenu($idUss){
        
        $menu = config('danielCore.tables.menu');
        $action = config('danielCore.tables.actions');
        $action_user = config('danielCore.tables.user_action');

        $menuItem = DB::table($menu)
            ->join($action_user,"$action_user.fk_action","$menu.fk_action") 
            ->join($action,"$action.id","$action_user.fk_action") 
            ->where("$action_user.fk_user",$idUss)
            ->select("$menu.*")
            ->orderBy("$menu.orden_default", 'asc')
            ->orderBy("$action.core", 'asc')
            ->get()
            ->unique('id')
            ->values();
                
        return $menuItem;
    }

    public function getActions($idUss){

        $actions = DB::table( config('danielCore.tables.actions'))
            ->join(config('danielCore.tables.user_action'),config('danielCore.tables.actions').".id",config('danielCore.tables.user_action').".fk_action")
            ->where("fk_user",$idUss)
            ->select(config('danielCore.tables.actions').".*")
            ->get();

        $actions->transform(function ($item) {
            $item->config = $item->config ? json_decode($item->config, true) : null;
            return $item;
        });

        return $actions;

    }



    public function getOrigin($id){
        
        $origin = DB::table(config('danielCore.tables.user_origin'))
            ->where("id",$id)
            ->select("*")
            ->get()
            ->first();

        return $origin;
    }

    public function getAllOrigin(){
        $origin = DB::table(config('danielCore.tables.user_origin'))
            ->select("*")
            ->get();

        return $origin;        
    }


    public function groups()
    {
        // eloquent para obtener el grupo automatico
        return $this->belongsToMany(
            Group::class,
            config('danielCore.tables.user_group'),   // tabla pivote
            'fk_user_core',      // FK del usuario en pivote
            'fk_group',      // FK del grupo en pivote
        );
    }

    public function getAllUser(){
        
        $users = config('danielCore.tables.users');

        $group = config('danielCore.tables.groups');
        $user_group = config('danielCore.tables.user_group');
        $disp = config('danielCore.tables.dispositivos');
      
        //$origin = config('danielCore.tables.user_origin');
        //->join($origin,"$origin.id","$users.fk_origin")

        $allUser = DB::table($users)
            ->select(
                "id",
                "fk_origin",
                "fk_externo",
                "nombre",
                "login",
                "email",
                "local",
                "activo",
            )
            ->get();
        
        $ids = $allUser->pluck("id");
        
        $userGroup = DB::table($user_group)
            ->join($group,"$group.id","$user_group.fk_group")
            ->whereIn("$user_group.fk_user_core",$ids)
            ->select(
                "$group.id",
                "$group.nombre",
                "$group.fk_origin",
                "$group.fk_externo",
                "$user_group.fecha",
                "$user_group.fk_user_core"
            )
            ->get()
            ->groupBy("fk_user_core");
        
        $dispositivos = DB::table("$disp")
            ->whereIn("$disp.fk_user",$ids)
            ->get()
            ->groupBy("fk_user");




        foreach($allUser as $u){
            $u->groups = $userGroup[$u->id] ?? collect();
            $u->dispositivos = $dispositivos[$u->id] ?? collect();
        }

        return $allUser;
    }

    public function getDataUserEdit($id){
        $dataReturn = [
            "val" => false,
            "usuario" => null,
        ];

        $userTable = config('danielCore.tables.users');
        $groupTable = config('danielCore.tables.groups');
        $user_groupTable = config('danielCore.tables.user_group');
        $originTable = config('danielCore.tables.user_origin');

        $actionTable = config('danielCore.tables.actions');
        $userActionTable = config('danielCore.tables.user_action');

        $userData = DB::table($userTable)
            ->select(
                "id",
                "fk_origin",
                "fk_externo",
                "nombre",
                "login",
                "email",
                "local",
                "activo",
            )
            ->where("id",$id)
            ->get()
            ->first();

        if($userData){
            
            $origin = DB::table($originTable)
                ->where("id",$userData->fk_origin)
                ->get()
                ->first();

            $userData->origin = $origin;

            $userGroup = DB::table($user_groupTable)
                ->join($groupTable,"$groupTable.id","$user_groupTable.fk_group")
                ->where("$user_groupTable.fk_user_core",$userData->id)
                ->select(
                    "$groupTable.id",
                    "$groupTable.nombre",
                    "$groupTable.fk_origin",
                    "$groupTable.fk_externo",
                    "$user_groupTable.fecha",
                    "$user_groupTable.fk_user_core"
                )
                ->get();

            $userData->groups = $userGroup;


            $userAction = DB::table($userActionTable)
                ->join($actionTable,"$userActionTable.fk_action","$actionTable.id")
                ->where("$userActionTable.fk_user",$userData->id)
                //->where("$actionTable.core",false)
                ->select(
                    "$userActionTable.id as id_user_action",
                    "$actionTable.id",
                    "$actionTable.nombre",
                    "$actionTable.nombre_rol",
                    "$actionTable.config",
                    "$userActionTable.fecha"
                )
                ->get();

            $userData->actions = $userAction;


            $dataReturn["usuario"] = $userData;
            $dataReturn["val"] = true;

        }

        return $dataReturn;
    }

}
