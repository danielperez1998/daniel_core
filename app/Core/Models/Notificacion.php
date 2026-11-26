<?php

namespace App\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

// Todo lo relacionado a apps, dispositivos (tokens FCM) y bandeja de notificaciones
class Notificacion extends Model
{

    public function getAppByCodigo($codigo){

        $apps = config('danielCore.tables.apps');

        return DB::connection("pgsql")
            ->table("$apps")
            ->where("$apps.codigo",$codigo)
            ->first();
    }

    public function registrarTokenDispositivo($id_uss,$token,$plataforma,$fk_app){

        $dataReturn = [
            "val" => false,
            "message" => "",
        ];

        try {
            $disp = config('danielCore.tables.dispositivos');
            $connPg = DB::connection("pgsql");

            $connPg->table("$disp")->upsert(
                [
                    [
                        'fk_user'    => $id_uss,
                        'token'      => $token,
                        'plataforma' => $plataforma,
                        'fk_app'     => $fk_app,
                        'fecha'      => DB::raw('NOW()'),
                    ]
                ],
                ['token'],
                ['fk_user', 'plataforma', 'fk_app', 'fecha']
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

    // al cerrar sesion en la app
    public function deleteFmcToken($token,$id){

        $disp = config('danielCore.tables.dispositivos');

        $connPg = DB::connection("pgsql");

        $connPg->table("$disp")
            ->where("$disp.token",$token)
            ->where("$disp.fk_user",$id)
            ->delete();

    }

    // dispositivos del usuario registrados en la app indicada
    public function getDispositivos($fk_user,$fk_app){
        $disp = config('danielCore.tables.dispositivos');

        return DB::table("$disp")
            ->where("$disp.fk_user",$fk_user)
            ->where("$disp.fk_app",$fk_app)
            ->get();
    }

    // cuando FCM indica que el token ya no esta registrado
    public function eliminarDispositivo($id){
        $disp = config('danielCore.tables.dispositivos');

        DB::table("$disp")
            ->where("$disp.id",$id)
            ->delete();
    }

    public function guardar($fk_user,$fk_app,$titulo,$cuerpo){
        $notif = config('danielCore.tables.notificaciones');

        DB::table("$notif")
            ->insert([
                "fk_user"   => $fk_user,
                "fk_app"    => $fk_app,
                "title"     => $titulo,
                "body"      => $cuerpo,
                "fecha_utc" => now()->utc(),
            ]);
    }

    // bandeja del usuario en la app indicada, desde el ultimo id que tiene el cliente
    public function getBandeja($fk_user,$fk_app,$lastId){
        $notif = config('danielCore.tables.notificaciones');

        return DB::table("$notif")
            ->where("$notif.fk_user",$fk_user)
            ->where("$notif.fk_app",$fk_app)
            ->where("$notif.id",'>',$lastId)
            ->orderBy("$notif.id",'asc')
            ->get();
    }

}
