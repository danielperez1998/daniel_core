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
        /** @var \App\Models\DanielCore\Usuario $user */

        $sesion_actions = $request->attributes->get('actions');
        $actionId = $request->attributes->get('action_id');
        $menuService = new MenuService($sesion_actions, $actionId);
        $menu = $menuService->getMenuWeb();

        // no-store: el navegador no guarda la spa en cache ni en bfcache; al volver atras la pide de nuevo
        return response()->view('app_gastos::Spa.app', [
            'sesion' => [
                'usuario' => $user->only(['id', 'nombre', 'email']), // solo lo que la UI necesita
                'menu' => $menu,
            ],
        ])->header('Cache-Control', 'no-store, private');
    }

    public function getGastos(Request $request){

        $modelGasto = new Gasto;
        $gastos = $modelGasto->getGastos();

        return response()->json($gastos, 200);
    }

}
