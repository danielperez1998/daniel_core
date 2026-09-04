<?php

namespace App\Models\AppOc;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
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

    public function rechazarOcs($arrOc, $fk_uss){

        $conn = DB::connection("sqlsrvErp");
        
        $dataReturn = [
            "val" => false,
            "arrOc" => [],
        ];

        foreach ($arrOc as &$oc) {
            
            try {
                
                
                $resultado = $this->executeProcedure(
                    $conn, 
                    'adquisiciones..pr_upd_rechazo_orden_compra', 
                    [$fk_uss, $oc["id"],$oc["motivo"]] 
                );
                
                
                $oc["rechazado"] = true;

            } catch (\Throwable $e) {
                $oc["rechazado"] = false;
            }

            if ($oc["rechazado"]) {
                $oc["message"] = "Orden de compra rechazada correctamente";
            } else {
                $oc["message"] = "No fue posible rechazar la orden";
            }
        }


        unset($oc);

        $dataReturn["val"] = true;
        $dataReturn["arrOc"] = $arrOc;

        return $dataReturn;
    }

    public function aprobarOcs($arrOc, $fk_uss){


        $conn = DB::connection("sqlsrvErp");

        $dataReturn = [
            "val" => false,
            "arrOc" => [],
        ];

        foreach ($arrOc as &$oc) {

            
            $resultado = $this->executeProcedure(
                $conn, 
                'adquisiciones..pr_upd_orden_compra', 
                [5, $fk_uss, $oc["id"]] 
            ); 
            
            /*
            $resultado = collect([
                (object) [
                    'idordencompra' => $oc["id"],
                    'aprobado' => true,
                    'tipocompra' => 0,
                ],
            ]);
            */

            $oc["aprobado"] = false;
            if ($resultado->isNotEmpty()) {
                $ocResult = $resultado->first();
                if ($ocResult->aprobado == 1) {
                    $oc["aprobado"] = true;
                    $oc["message"] = "Orden de compra aprobada correctamente";
                } else {
                    $oc["message"] = "La orden de compra no pudo ser aprobada";
                }
            } else {
                $oc["message"] = "Orden de compra no encontrada";
            }
        }


        unset($oc);

        $dataReturn["val"] = true;
        $dataReturn["arrOc"] = $arrOc;

        return $dataReturn;
    }

    public function getDetalleOc($idOc,$fk_uss){
        $dataReturn = [
            "val" => false,
            "message" => "",
            "cabecera" => [],
            "detalle" => [],
        ];

        $conn = DB::connection("sqlsrvErp");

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

    public function getOc($fk_uss){

        $conn = DB::connection("sqlsrvErp");
        
        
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
        
        logger()->info(
            json_encode([
                "todas" => $result
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        ); 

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
