<?php

namespace App\Core\Models;


use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\HasApiTokens;

use Illuminate\Support\Facades\Log;

use App\Core\Models\Group;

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


    public function agregarUserMaestro($data){
        $dataReturn = [
            "val" => false,
            "message" => "",
            "newUser" => null,
        ];

        $user = config('danielCore.tables.users');
        $connPg = DB::connection('pgsql');

        $connSqlr = DB::connection("sqlsrvMaestros");

        $userMaestro = $connSqlr->table('usuario')
            ->join("centro_costo","centro_costo.idcentrocosto","usuario.idcentrocosto")
            ->where("idusuario",$data["idUserMaestro"])
            ->where('bloqueado', 0)
            ->select(
                "usuario.*",
                "centro_costo.nombre_centrocosto as nombre_centrocosto",
            )
            ->first();

        if($userMaestro){

            try {
                $connPg->transaction(function () use ($connPg,$data,$userMaestro,&$dataReturn){
        
                    $userInterno = Usuario::on('pgsql')
                        ->with("groups")
                        ->where("fk_origin",2) 
                        ->where("fk_externo",$userMaestro->idusuario)
                        ->get()
                        ->first();

                    if($userInterno){

                        throw new \Exception('El usuario ya existe en la base local');
                    }else{

                        $connPg->table(config('danielCore.tables.users'))->insert([
                            "fk_origin" => 2,
                            "fk_externo" => $userMaestro->idusuario,
                            "nombre" => $userMaestro->nombre_usuario,
                            "login" => $userMaestro->login_usuario,
                            "email" => $userMaestro->mail_usuario,
                            "local" => false,
                            "activo" => true,
                        ]);


                        $userInterno = Usuario::on('pgsql')
                            ->where("fk_origin",2)
                            ->where("fk_externo",$userMaestro->idusuario)
                            ->get()
                            ->first();

                        if($userInterno){
                            //agrega grupo externo a la tabla de grupos si no existe
                            $connPg->table(config('danielCore.tables.groups'))->insertOrIgnore([
                                "nombre" => $userMaestro->nombre_centrocosto,
                                "fk_origin" => 2,
                                "fk_externo" => $userMaestro->idcentrocosto,
                            ]);

                            // obtiene el grupo insertado o existente
                            $grupo = $connPg->table(config('danielCore.tables.groups'))
                                ->where("fk_origin",2)
                                ->where("fk_externo",$userMaestro->idcentrocosto)
                                ->get()
                                ->first();
                        
                            // inserta el grupo al usuario si no exite
                            $connPg->table(config('danielCore.tables.user_group'))->insertOrIgnore([
                                "fk_user_core" => $userInterno->id,
                                "fk_group" => $grupo->id,
                                "fecha" =>  DB::raw("NOW()"),
                            ]);
                            
                            
                            $actionAdd = [];
                            foreach($data["action"] as $action){
                                if($action["action"] == "add"){
                                    $actionAdd []= [
                                        "fk_action" => $action["id"],
                                        "fk_user" => $userInterno->id,
                                        "fecha" => DB::raw('NOW()'),
                                    ];
                                }
                            }
                
                            if(count($actionAdd) > 0){
                                $connPg->table(config('danielCore.tables.user_action'))
                                ->insertOrIgnore($actionAdd);
                            }

                            $userInterno->load('groups');
                            
                        }else{
                            throw new \Exception('a ocurrido un error');                         
                        } 
                    }
                    
                    $dataReturn["newUser"] = $userInterno;
                });
                
                $dataReturn["val"] = true;
                $dataReturn["message"] = "usuario agregado correctamente";     

            }catch (\Throwable $e) {

                $mensaje = "";
                if ($e instanceof \Illuminate\Database\QueryException) {
                    $detalle = $e->errorInfo[2] ?? '';
                    if (str_contains($detalle, 'email_por_origen')) {
                        $mensaje = 'El correo electrónico ya está registrado para este origen.';
                    }
                }

                if($mensaje == ""){
                    $mensaje = $e->getMessage();
                }

                $dataReturn["val"] = false;
                $dataReturn["message"] = $mensaje ;                
            }
        
        }else{
            $dataReturn["val"] = false;
            $dataReturn["message"] = "Id no encontrado en base maestros";    
        }

        return $dataReturn;

    }

    public function desbloquearUsuario($id){
        $user = config('danielCore.tables.users');
        $connPg = DB::connection('pgsql');

        $actualizados = $connPg->table($user)
            ->where('id', $id)
            ->update([
                'activo' => true
            ]);

        $resultado = $actualizados > 0;

        return $resultado;
    }

    public function bloquearUsuario($id){
        $user = config('danielCore.tables.users');
        $sessions = config('danielCore.tables.sessions');
        $sanctum = config('danielCore.tables.personal_access_tokens');

        $connPg = DB::connection('pgsql');

        $actualizados = $connPg->table($user)
            ->where('id', $id)
            ->update([
                'activo' => false
            ]);



        $resultado = $actualizados > 0;

        if($resultado){

            $connPg->table($sessions)
                ->where('user_id', $id)
                ->delete();

            $connPg->table($sanctum)
                ->where('tokenable_id', $id)
                ->delete();
        }

        return $resultado;
    }

    public function getAllUserMaestro(){

        $conn = DB::connection("sqlsrvMaestros");

        $users = $conn->table("usuario")
            ->join("centro_costo","usuario.idcentrocosto","centro_costo.idcentrocosto")
            ->select(
                "idusuario",
                "login_usuario",
                "mail_usuario",
                "usuario.nombre_usuario",
                "usuario.idcentrocosto",
                "centro_costo.nombre_centrocosto",
            )
            ->where("bloqueado",0)
            ->orderBy("usuario.idcentrocosto")
            ->orderBy("usuario.nombre_usuario")
            ->get();
        
        return $users;        

    }

    public function updateUserEdit($data){
        
        $dataReturn = [
            "val" => false,
            "message" => "",
        ];    

        $connPg = DB::connection("pgsql");
        Log::info("edicion de usuario!!!");

        try{
            $connPg->transaction(function () use ($connPg,$data){
                
                $action = config('danielCore.tables.actions');
                $action_user = config('danielCore.tables.user_action');
                $group_user = config('danielCore.tables.user_group');
    
                //group edit
    
                $groupAdd = [];
                $groupRemove = [];
                foreach($data["group"] as $group){
                    if($group["action"] == "add"){
                        $groupAdd []= [
                            "fk_group" => $group["id"],
                            "fk_user_core" => $data["userId"],
                            "fecha" => DB::raw('NOW()'),
                        ];
                    }elseif($group["action"] == "remove"){
                        $groupRemove []= $group["id"];
                    }
                }
    
                if(count($groupAdd) > 0){
                    $connPg->table("$group_user")
                    ->insertOrIgnore($groupAdd);
                }
    
                if(count($groupRemove) > 0){
                    $connPg->table("$group_user")
                    ->whereIn("fk_group",$groupRemove)
                    ->where("fk_user_core", $data["userId"])
                    ->delete();
                }
    
    
                //action edit
    
                $actionAdd = [];
                $actionRemove = [];
                foreach($data["action"] as $action){
                    if($action["action"] == "add"){
                        $actionAdd []= [
                            "fk_action" => $action["id"],
                            "fk_user" => $data["userId"],
                            "fecha" => DB::raw('NOW()'),
                        ];
                    }elseif($action["action"] == "remove"){
                        $actionRemove []= $action["id"];
                    }
                }
    
                if(count($actionAdd) > 0){
                    $connPg->table("$action_user")
                    ->insertOrIgnore($actionAdd);
                }
    
                if(count($actionRemove) > 0){
                    $connPg->table("$action_user")
                    ->whereIn("fk_action",$actionRemove)
                    ->where("fk_user", $data["userId"])
                    ->delete();
                }


                $sessions = config('danielCore.tables.sessions');
                $sanctum = config('danielCore.tables.personal_access_tokens');

                $connPg->table($sessions)
                    ->where('user_id', $data["userId"])
                    ->delete();

                $connPg->table($sanctum)
                    ->where('tokenable_id', $data["userId"])
                    ->delete();
    
            });
            $dataReturn["val"] = true;
            $dataReturn["message"] = "cambios realizados";
        }catch(\Throwable $e){
            $mensaje = $e->getMessage();
            Log::info($mensaje);
            $dataReturn["val"] = false;
            $dataReturn["message"] = $mensaje;
        }

        return $dataReturn;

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

    // $devMode = true usa la BD de desarrollo (app/api), false usa produccion (web)
    public function MaestrosLoginValidate($data,$origin,$devMode){
        //logica de validacion con el usuario externo
        // se puede auto agregar aqui si hace falta
        $conn = DB::connection($devMode ? "sqlsrvMaestrosDev" : "sqlsrvMaestros");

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

            // hace un update del usuario a la pass que llegue $data["pass"]
            /*
            $conn->table('usuario')
                ->where('idusuario', $userExterno->idusuario)
                ->update([
                    'password_usuario' => $conn->raw("CONVERT(VARBINARY(32), '{$shaPass}', 2)")
                ]); 
            */


            if( strcasecmp($shaPass, $dbPass) === 0 ){
                logger()->info(json_encode("pasoooo"));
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
                            
                            $connPg->table(config('danielCore.tables.users'))->insert([
                                "fk_origin" => $origin->id,
                                "fk_externo" => $userExterno->idusuario,
                                "nombre" => $userExterno->nombre_usuario,
                                "login" => $userExterno->login_usuario,
                                "email" => $userExterno->mail_usuario,
                                "local" => false,
                                "activo" => true,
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
                            }else{
                                throw new \Exception('a ocurrido un error');                         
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

    public function getActions($idUss){
        
        $t_user_action = config('danielCore.tables.user_action');
        $t_action = config('danielCore.tables.actions');
        $t_system = config('danielCore.tables.systems');

        $actions = DB::table("$t_action")
            ->join("$t_user_action","$t_action.id","$t_user_action.fk_action")
            ->join("$t_system","$t_system.id","$t_action.fk_system")
            ->where("$t_user_action.fk_user",$idUss)
            ->select(
                "$t_action.*",
                "$t_system.nombre as sistema"
            )
            ->get();

        $actions->transform(function ($item) {
            $item->config = $item->config ? json_decode($item->config, true) : null;
            return $item;
        });

        return $actions->toArray();

    }

    public function getSystems($id_uss){
        
        $actionTable = config('danielCore.tables.actions');
        $user_action = config('danielCore.tables.user_action');
        $systemTable = config('danielCore.tables.systems');
        

        $systems = DB::table($user_action)
            ->join($actionTable,"$actionTable.id","$user_action.fk_action")
            ->join("$systemTable","$systemTable.id","$actionTable.fk_system")
            ->where("$user_action.fk_user",$id_uss)
            ->select("$systemTable.*")
            ->distinct()
            ->get();    

        return $systems;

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
