<?php

namespace App\App_gastos\Service;


// cursor para paginacion por keyset (scroll infinito) de los historiales
// guarda la fecha de orden y el id del ultimo elemento de la pagina, en base64
// la siguiente pagina trae los elementos con (fecha, id) menor al del cursor (orden descendente)
class CursorService
{
    public static function encode($fecha, $id){
        return base64_encode(json_encode([
            'f'  => (string) $fecha,
            'id' => (int) $id,
        ]));
    }

    // retorna ['f' => fecha, 'id' => id] o null si el cursor no es valido
    public static function decode($cursor){

        if (!is_string($cursor) || $cursor === '') {
            return null;
        }

        $json = base64_decode($cursor, true);
        if ($json === false) {
            return null;
        }

        $datos = json_decode($json, true);
        if (!is_array($datos)
            || !isset($datos['f'], $datos['id'])
            || !is_string($datos['f'])
            || $datos['f'] === ''
            || !is_int($datos['id'])) {
            return null;
        }

        // la fecha debe ser valida para que la consulta no falle al convertirla
        try {
            new \DateTimeImmutable($datos['f']);
        } catch (\Throwable $e) {
            return null;
        }

        return ['f' => $datos['f'], 'id' => $datos['id']];
    }
}
