<?php

namespace App\App_gastos\Controllers\Api;

use Illuminate\Http\Request;
use App\App_gastos\Models\Gasto;

class GastoController
{

    public function getGastos(Request $request){

        $modelGasto = new Gasto;
        $gastos = $modelGasto->getGastos();

        return response()->json($gastos, 200);
    }

}
