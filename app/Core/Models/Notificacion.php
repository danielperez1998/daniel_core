<?php

namespace App\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

use App\Core\Jobs\EnviarNotificacion;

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

    public function registrarTokenDispositivo($id_uss,$token,$plataforma,$fk_app,$fk_sanctum_token){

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
                        'fk_sanctum_token' => $fk_sanctum_token,
                        'fecha'      => DB::raw('NOW()'),
                    ]
                ],
                ['token'],
                ['fk_user', 'plataforma', 'fk_app', 'fk_sanctum_token', 'fecha']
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

    // al cerrar sesion en la app: borra todos los dispositivos ligados al token sanctum
    public function deleteDispositivosBySanctumToken($fk_sanctum_token){

        $disp = config('danielCore.tables.dispositivos');

        $connPg = DB::connection("pgsql");

        $connPg->table("$disp")
            ->where("$disp.fk_sanctum_token",$fk_sanctum_token)
            ->delete();

    }

    // al refrescar el token sanctum: los dispositivos pasan del token viejo al nuevo
    public function reasignarDispositivosSanctumToken($idTokenViejo,$idTokenNuevo){

        $disp = config('danielCore.tables.dispositivos');

        DB::connection("pgsql")
            ->table("$disp")
            ->where("$disp.fk_sanctum_token",$idTokenViejo)
            ->update(["fk_sanctum_token" => $idTokenNuevo]);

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

    // Punto de entrada para los modulos: registra la notificacion como pendiente
    // (fecha_enviada NULL) y encola su envio. $data se envia siempre en el push, aunque sea vacio.
    public function registrar($fk_user,$codigoApp,$titulo,$cuerpo,array $data){

        $app = $this->getAppByCodigo($codigoApp);
        if(!$app){
            Log::warning('Notificacion::registrar: app no valida', [
                'app'     => $codigoApp,
                'fk_user' => $fk_user,
            ]);
            return null;
        }

        $notif = config('danielCore.tables.notificaciones');

        $id = DB::table("$notif")
            ->insertGetId([
                "fk_user"   => $fk_user,
                "fk_app"    => $app->id,
                "title"     => $titulo,
                "body"      => $cuerpo,
                // (object) para que un arreglo vacio se guarde como {} y no como []
                "data"      => json_encode((object) $data),
                "fecha_utc" => now()->utc(),
            ]);

        EnviarNotificacion::dispatch($id);

        return $id;
    }

    public function getNotificacionById($id){
        $notif = config('danielCore.tables.notificaciones');

        return DB::table("$notif")
            ->where("$notif.id",$id)
            ->first();
    }

    // marca la notificacion como procesada; devuelve false si ya estaba marcada
    public function marcarEnviada($id){
        $notif = config('danielCore.tables.notificaciones');

        $filas = DB::table("$notif")
            ->where("$notif.id",$id)
            ->whereNull("$notif.fecha_enviada")
            ->update(["fecha_enviada" => DB::raw('NOW()')]);

        return $filas > 0;
    }

    // bandeja del usuario en la app indicada, desde el ultimo id que tiene el cliente
    // las 50 mas recientes sobre lastId; si hay mas queda un hueco (aceptado)
    public function getBandeja($fk_user,$fk_app,$lastId){
        $notif = config('danielCore.tables.notificaciones');

        return DB::table("$notif")
            ->where("$notif.fk_user",$fk_user)
            ->where("$notif.fk_app",$fk_app)
            ->where("$notif.id",'>',$lastId)
            ->orderBy("$notif.id",'desc')
            ->limit(50)
            ->get()
            ->reverse()
            ->values();
    }

    // marca como leida una notificacion del usuario en la app indicada
    // devuelve false si la notificacion no existe o no le pertenece; si ya estaba leida conserva la primera fecha
    public function marcarLeida($id,$fk_user,$fk_app){
        $notif = config('danielCore.tables.notificaciones');

        $existe = DB::table("$notif")
            ->where("$notif.id",$id)
            ->where("$notif.fk_user",$fk_user)
            ->where("$notif.fk_app",$fk_app)
            ->exists();

        if(!$existe){
            return false;
        }

        DB::table("$notif")
            ->where("$notif.id",$id)
            ->whereNull("$notif.fecha_leida")
            ->update(["fecha_leida" => DB::raw('NOW()')]);

        return true;
    }

}
