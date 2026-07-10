<?php

namespace App\Http\Controllers\DanielCore\Usuario;

use App\Http\Controllers\Controller;
use App\Models\DanielCore\Group;
use Illuminate\Http\Request;
use App\Models\DanielCore\Usuario;
use Illuminate\Support\Facades\Log;

class UsuarioController extends Controller
{
    //s

    public function getDataUserCrud(){
        
        $modelUsuario = new Usuario();
        $modelGroup = new Group();
        $usuarios = $modelUsuario->getAllUser();
        $groups = $modelGroup->getAllGroup();

        return response()->json([
            "usuarios" => $usuarios,
            "groups" => $groups,
        ],200);
    }

    public function viewCrudUsuario(){
        
        $modelUsuario = new Usuario();
        $origins = $modelUsuario->getAllOrigin();
  

        $actions = session('actions');
        $menu = session('menu');        

        return view('DanielCore.Usuario.usuario',[
            'arrOrigin' => $origins,
            'actions' => $actions,
            'menu' => $menu,
        ]);
    }
}
