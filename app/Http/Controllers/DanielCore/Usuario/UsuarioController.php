<?php

namespace App\Http\Controllers\DanielCore\Usuario;

use App\Http\Controllers\Controller;
use App\Models\DanielCore\Actions;
use App\Models\DanielCore\Group;
use Illuminate\Http\Request;
use App\Models\DanielCore\Usuario;
use Illuminate\Support\Facades\Log;

class UsuarioController extends Controller
{
    //s
    public function getDataUserEdit(Request $request){


        $data = $request->json()->all();

        $modelUsuario = new Usuario();
        $result = $modelUsuario->getDataUserEdit($data["id"]);

        if($result["val"]){
            return response()->json($result["usuario"],200);
        }else{
            return response()->json([
                "message" => ""
            ],404);
        }

    }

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
        $modelAction = new Actions();
        $origins = $modelUsuario->getAllOrigin();
        $actions = $modelAction->getAllActions();
  

        $menu = session('menu');        

        return view('DanielCore.Usuario.usuario',[
            'arrOrigin' => $origins,
            'actions' => $actions,
            'menu' => $menu,
        ]);
    }
}
