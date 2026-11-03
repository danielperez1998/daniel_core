<?php

namespace App\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Logs extends Model
{
    //
    protected $table;

    public $timestamps = false;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->table = config('danielCore.tables.logs');
    }

    // $fk_uss es el id de user_system_core, no el fk_externo
    // si falla el insert no se corta la operacion que se esta registrando
    public function registrar($fk_uss, $accion, $query){
        try {
            DB::table($this->table)
                ->insert([
                    'fk_uss' => $fk_uss,
                    'accion' => $accion,
                    'query' => $query,
                ]);
        } catch (\Throwable $e) {
            Log::error('No fue posible guardar el log: '.$e->getMessage());
        }
    }

    // reemplaza los ? por sus valores para guardar la query tal cual se ejecuto
    public function interpolar($sql, array $params){
        // se busca desde despues del ultimo valor insertado, por si un valor trae '?'
        $offset = 0;
        foreach ($params as $param) {
            if (is_null($param)) {
                $valor = 'NULL';
            } elseif (is_bool($param)) {
                $valor = $param ? '1' : '0';
            } elseif (is_int($param) || is_float($param)) {
                $valor = (string) $param;
            } else {
                $valor = "'".str_replace("'", "''", (string) $param)."'";
            }

            $pos = strpos($sql, '?', $offset);
            if ($pos === false) {
                break;
            }
            $sql = substr_replace($sql, $valor, $pos, 1);
            $offset = $pos + strlen($valor);
        }

        return $sql;
    }
}
