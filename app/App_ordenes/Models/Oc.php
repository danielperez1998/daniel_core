<?php

namespace App\App_ordenes\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use App\Core\Models\Logs;
use PDO;

class Oc extends Model
{

    public function saveNotify($arrSave){
        DB::table('notificaciones')
            ->insert($arrSave);
    }

    public function saveOrderNotified($arrSave){
        DB::table('ordenes_notificadas')
            ->insert($arrSave);
    }

    public function getOrdersNotNotified($orders, $fk_user)
    {
        $idsOc = collect($orders)
            ->pluck('id')
            ->toArray();

        $notified = DB::table('ordenes_notificadas')
            ->where('fk_user', $fk_user)
            ->whereIn('id_oc', $idsOc)
            ->pluck('id_oc')
            ->toArray();

        return collect($orders)
            ->reject(function ($order) use ($notified) {
                return in_array($order['id'], $notified);
            })
            ->values()
            ->toArray();
    }

    // $fk_uss es el fk_externo (usuario ERP), $fk_user es el id de user_system_core (para el log)
    public function rechazarOcs($arrOc, $fk_uss, $fk_user, $devMode){

        $conn = DB::connection($devMode ? "sqlsrvErpDev" : "sqlsrvErp");
        $modelLogs = new Logs;

        $dataReturn = [
            "val" => false,
            "arrOc" => [],
        ];

        foreach ($arrOc as &$oc) {
            $params = [$fk_uss, $oc["id"],$oc["motivo"]];
            try {
                $this->executeProcedure(
                    $conn,
                    'adquisiciones..pr_upd_rechazo_orden_compra',
                    $params
                );
            } catch (\Throwable $e) {

            }
        }
        unset($oc);

        //revision si aun existen las ocs
        $idsPendientes = null;
        try {
            $ocListResult = $this->executeProcedure(
                $conn,
                'adquisiciones..pr_sel_solicitud',
                [
                    62, $fk_uss, 0, 0, 0, 0, 0, 1
                ]
            );
            $idsPendientes = $ocListResult->pluck('idordencompra')->all();
        } catch (\Throwable $e) {

        }

        foreach ($arrOc as &$oc) {
            $oc["rechazado"] = true; // siempre es true porque el procedimiento lanza excepciones, a menos que la validacion funcione
            if ($idsPendientes !== null) {
                $oc["rechazado"] = !in_array($oc["id"], $idsPendientes);
            }
            if ($oc["rechazado"]) {
                $oc["message"] = "Orden de compra rechazada correctamente";
                $accion = "Rechazó OC {$oc["id"]}";
            } else {
                $oc["message"] = "No fue posible rechazar la orden";
                $accion = "Intentó rechazar OC {$oc["id"]} (falló)";
            }

            $modelLogs->registrar(
                $fk_user,
                $accion,
                $modelLogs->interpolar('EXEC adquisiciones..pr_upd_rechazo_orden_compra ?, ?, ?', [$fk_uss, $oc["id"], $oc["motivo"]])
            );
        }
        
        unset($oc);


        $dataReturn["val"] = true;
        $dataReturn["arrOc"] = $arrOc;

        return $dataReturn;
    }

    // $fk_uss es el fk_externo (usuario ERP), $fk_user es el id de user_system_core (para el log)
    public function aprobarOcs($arrOc, $fk_uss, $fk_user, $devMode){

        $conn = DB::connection($devMode ? "sqlsrvErpDev" : "sqlsrvErp");
        $modelLogs = new Logs;

        $dataReturn = [
            "val" => false,
            "arrOc" => [],
        ];

        foreach ($arrOc as &$oc) {
            $params = [5, $fk_uss, $oc["id"]];
            try {
                $this->executeProcedure(
                    $conn,
                    'adquisiciones..pr_upd_orden_compra',
                    $params
                );
            } catch (\Throwable $e) {

            }
        }
        unset($oc);

        //revision si aun existen las ocs
        $idsPendientes = null;
        try {
            $ocListResult = $this->executeProcedure(
                $conn,
                'adquisiciones..pr_sel_solicitud',
                [
                    62, $fk_uss, 0, 0, 0, 0, 0, 1
                ]
            );
            $idsPendientes = $ocListResult->pluck('idordencompra')->all();
        } catch (\Throwable $e) {

        }

        foreach ($arrOc as &$oc) {
            $oc["aprobado"] = true; // siempre es true porque el procedimiento lanza excepciones, a menos que la validacion funcione
            if ($idsPendientes !== null) {
                $oc["aprobado"] = !in_array($oc["id"], $idsPendientes);
            }
            if ($oc["aprobado"]) {
                $oc["message"] = "Orden de compra aprobada correctamente";
                $accion = "Aprobó OC {$oc["id"]}";
            } else {
                $oc["message"] = "La orden de compra no pudo ser aprobada";
                $accion = "Intentó aprobar OC {$oc["id"]} (falló)";
            }

            $modelLogs->registrar(
                $fk_user,
                $accion,
                $modelLogs->interpolar('EXEC adquisiciones..pr_upd_orden_compra ?, ?, ?', [5, $fk_uss, $oc["id"]])
            );
        }
        unset($oc);

        $dataReturn["val"] = true;
        $dataReturn["arrOc"] = $arrOc;

        return $dataReturn;
    }

    public function getDetalleOc($idOc,$fk_uss,$devMode){
        $dataReturn = [
            "val" => false,
            "message" => "",
            "cabecera" => [],
            "detalle" => [],
        ];

        $conn = DB::connection($devMode ? "sqlsrvErpDev" : "sqlsrvErp");

        $result1 = $this->executeProcedure(
            $conn,
            'adquisiciones..pr_sel_orden_compra',
            [
                2,1,$idOc
            ]
        );

        if ($result1->isNotEmpty()) {

            $dataReturn["cabecera"] = $result1->first();

            $dataReturn["cabecera"]->destinatario = array_values(
                array_map(
                    'trim',
                    array_filter(explode(',', $dataReturn["cabecera"]->destinatario ?? ''))
                )
            );

            //$dataReturn["cabecera"]->destinatario[] = "Daniel Perez";

            $result2 = $this->executeProcedure(
                $conn,
                'adquisiciones..pr_sel_detalle_orden_compra2',
                [
                    2,1,$idOc
                ]
            );

           

            $dataReturn["detalle"] = $result2;
            $dataReturn["val"] = true;

            logger()->info(
                json_encode([
                    "detalle" => $dataReturn["detalle"],
                    "cabecera" => $dataReturn["cabecera"],
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
            );            
        }else{
            $dataReturn["message"] = "Orden de compra no disponible";
        }
        


        return $dataReturn;
    }

    public function getOc($fk_uss,$devMode){

        $conn = DB::connection($devMode ? "sqlsrvErpDev" : "sqlsrvErp");
        
        
        $result = $this->executeProcedure(
            $conn,
            'adquisiciones..pr_sel_solicitud',
            [
                62, $fk_uss, 0, 0, 0, 0, 0, 1
            ]
        );

        /*
        $result = $this->executeProcedure(
            $conn,
            'adquisiciones..pr_sel_solicitud',
            [
                62, 881, 0, 0, 0, 0, 0, 1
            ]
        );
        */
        
        return $result;
    }

    function executeProcedure($conn, string $procedure, array $params = []): Collection {

        $pdo = $conn->getPdo();

        $placeholders = implode(', ', array_fill(0, count($params), '?'));

        $stmt = $pdo->prepare(
            "EXEC {$procedure}" . ($placeholders ? " {$placeholders}" : '')
        );

        $stmt->execute($params);

        do{
            if ($stmt->columnCount() > 0) {
                return collect($stmt->fetchAll(PDO::FETCH_OBJ));
            }
        } while ($stmt->nextRowset());

        return collect();
    }

}
