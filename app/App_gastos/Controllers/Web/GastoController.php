<?php

namespace App\App_gastos\Controllers\Web;

use Illuminate\Http\Request;
use App\App_gastos\Models\Gasto;
use App\App_gastos\Service\MenuService;

use Illuminate\Support\Facades\Auth;

class GastoController
{

    public function viewGastos(Request $request){

        $user = Auth::user();

        $sesion_actions = $request->attributes->get('actions');
        $actionId = $request->attributes->get('action_id');
        $menuService = new MenuService($sesion_actions, $actionId);
        $menu = $menuService->getMenuWeb();

        return view('app_gastos::Gastos.gastos', [
            'menu' => $menu,
            'usuario' => $user,
        ]);
    }

    public function getGastos(Request $request){

        $modelGasto = new Gasto;
        $gastos = $modelGasto->getGastos();

        return response()->json($gastos, 200);
    }

}
