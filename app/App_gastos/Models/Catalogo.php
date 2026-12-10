<?php

namespace App\App_gastos\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Catalogo extends Model
{
    const ESTADO_GASTO_SIN_RENDIR = 'sin_rendir';

    // $fk_uss es el id de user_system_core
    public function getCatalogo($fk_uss){

        $dataReturn = [
            "val" => false,
            "message" => "",
            "politicas" => [],
            "monedas" => [],
            "tarifa_km" => null,
            "tipos_documento" => [],
        ];

        try {
            $conn = DB::connection("pgsql");

            $dataReturn["politicas"] = $this->getPoliticas($conn, $fk_uss);
            $dataReturn["monedas"] = $this->getMonedas($conn);
            $dataReturn["tarifa_km"] = $this->getTarifaKm($conn);
            $dataReturn["tipos_documento"] = $this->getTiposDocumento($conn);
            $dataReturn["val"] = true;

        } catch (\Throwable $e) {
            Log::error('getCatalogo: '.$e->getMessage());
            $dataReturn["message"] = "No fue posible obtener el catálogo";
        }

        return $dataReturn;
    }

    // politicas activas del rendidor + inactivas que aun tienen gastos sin rendir
    // activa = rendidor_politica.activo y politica.activa (no se eliminan, solo se desactivan)
    private function getPoliticas($conn, $fk_uss){

        $politicas = $conn->table('rediciones.rendidor_politica as rp')
            ->join('rediciones.politica as p', 'p.id', '=', 'rp.fk_politica')
            ->where('rp.fk_uss', $fk_uss)
            ->where(function ($q) {
                $q->where(function ($q2) {
                    $q2->where('rp.activo', true)
                        ->where('p.activa', true);
                })->orWhereExists(function ($q2) {
                    $q2->select(DB::raw(1))
                        ->from('rediciones.gasto as g')
                        ->whereColumn('g.fk_rendidor', 'rp.id')
                        ->where('g.estado', self::ESTADO_GASTO_SIN_RENDIR);
                });
            })
            ->orderBy('p.nombre')
            ->get([
                'rp.id as id_rendidor_politica',
                'p.id',
                'p.nombre',
                DB::raw('(rp.activo and p.activa) as activa'),
            ]);

        if ($politicas->isEmpty()) {
            return [];
        }

        $idsPolitica = $politicas->pluck('id')->unique()->values()->all();

        $tiposGasto = $conn->table('rediciones.politica_tipo_gasto')
            ->whereIn('fk_politica', $idsPolitica)
            ->orderBy('fk_tipo_gasto')
            ->get(['fk_politica', 'fk_tipo_gasto'])
            ->groupBy('fk_politica');

        $cuentas = $conn->table('rediciones.politica_cuenta as pc')
            ->join('rediciones.cuenta_gasto as c', 'c.id', '=', 'pc.fk_cuenta_gasto')
            ->whereIn('pc.fk_politica', $idsPolitica)
            ->where('c.activa', true)
            ->orderBy('c.codigo')
            ->get(['pc.fk_politica', 'c.id', 'c.codigo', 'c.nombre'])
            ->groupBy('fk_politica');

        $empresas = $conn->table('rediciones.politica_empresa as pe')
            ->join('rediciones.empresa as e', 'e.id', '=', 'pe.fk_empresa')
            ->whereIn('pe.fk_politica', $idsPolitica)
            ->where('e.activa', true)
            ->orderBy('e.nombre')
            ->get(['pe.fk_politica', 'e.id', 'e.nombre'])
            ->groupBy('fk_politica');

        return $politicas->map(function ($p) use ($tiposGasto, $cuentas, $empresas) {
            return [
                "id_rendidor_politica" => $p->id_rendidor_politica,
                "id" => $p->id,
                "nombre" => $p->nombre,
                "activa" => (bool) $p->activa,
                "tipos_gasto" => collect($tiposGasto->get($p->id, []))
                    ->pluck('fk_tipo_gasto')
                    ->values()
                    ->all(),
                "cuentas" => collect($cuentas->get($p->id, []))
                    ->map(fn ($c) => ["id" => $c->id, "codigo" => $c->codigo, "nombre" => $c->nombre])
                    ->values()
                    ->all(),
                "empresas" => collect($empresas->get($p->id, []))
                    ->map(fn ($e) => ["id" => $e->id, "nombre" => $e->nombre])
                    ->values()
                    ->all(),
            ];
        })->values()->all();
    }

    private function getMonedas($conn){
        return $conn->table('rediciones.moneda')
            ->orderBy('id')
            ->get(['id', 'sigla', 'nombre']);
    }

    // tipos de documento de los gastos de monto (boleta, factura, recibo)
    private function getTiposDocumento($conn){
        return $conn->table('rediciones.tipo_documento')
            ->orderBy('id')
            ->get(['id', 'nombre']);
    }

    // tarifa vigente: la activa; si hubiera mas de una, la creada mas recientemente
    private function getTarifaKm($conn){
        return $conn->table('rediciones.tarifa_kilometro')
            ->where('activa', true)
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->first(['id', 'valor_km']);
    }

}
