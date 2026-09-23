<?php

namespace App\Core\Controllers\Web;

use Illuminate\Http\Request;

use App\Core\Models\Actions;
use App\Core\Models\Group;
use App\Core\Models\Usuario;
use App\Core\Service\MenuService;
use Illuminate\Support\Facades\Auth;

class UsuarioController
{

    public function agregarUserMaestro(Request $request){

        $request->validate([
            "idUserMaestro" => ['required', 'integer'],
            'action' => ['present', 'array'],
            'action.*.id' => ['required', 'integer'],
            'action.*.action' => ['required', 'string'],
        ]);

        $data = $request->json()->all();    
        $modelUsuario = new Usuario();

        $result = $modelUsuario->agregarUserMaestro($data);

        if($result["val"]){
            return response()->json([
                "message" => "Usuario agregado con exito",
                "newUser" => $result["newUser"]
            ],200);
        }else{
            return response()->json([
                "message" => $result["message"]
            ],409);
        }

    }

    public function desbloquearUsuario(Request $request){
        $request->validate([
            "userId" => ['required', 'integer'],
        ]);

        $data = $request->json()->all();    
        $modelUsuario = new Usuario();

        $result = $modelUsuario->desbloquearUsuario($data["userId"]);

        if($result){
            return response()->json([
                "message" => "Usuario desbloqueado con exito"
            ],200);
        }else{
            return response()->json([
                "message" => "no se ha podido realizar la accion"
            ],409);
        }

    }
    public function bloquearUsuario(Request $request){
        $request->validate([
            "userId" => ['required', 'integer'],
        ]);

        $data = $request->json()->all();    
        $modelUsuario = new Usuario();

        $result = $modelUsuario->bloquearUsuario($data["userId"]);

        if($result){
            return response()->json([
                "message" => "Usuario bloqueado con exito"
            ],200);
        }else{
            return response()->json([
                "message" => "no se ha podido realizar la accion"
            ],409);
        }

    }

    public function getUserMaestro(Request $request){
        
        $data = $request->json()->all();        
        $modelUsuario = new Usuario();
        return response()->json($modelUsuario->getAllUserMaestro(),200);
    }

    public function updateUserEdit(Request $request){

        $request->validate([
            "userId" => ['required', 'integer'],
            'action' => ['present', 'array'],
            'action.*.id' => ['required', 'integer'],
            'action.*.action' => ['required', 'string'],
            
            'group' => ['present', 'array'],
            'group.*.id' => ['required', 'integer'],
            'group.*.action' => ['required', 'string'],
        ]);

        
        $data = $request->json()->all();
        
        $modelUsuario = new Usuario();
        $result = $modelUsuario->updateUserEdit($data);
        $newData = null;
        if($result["val"]){

            $newDataResult = $modelUsuario->getDataUserEdit($data["userId"]);
            if($newDataResult["val"]){
                $newData = $newDataResult["usuario"];
            }

            return response()->json([
                "usuario" => $newData,
                "message" => $result["message"]
            ],200);
        }else{
            return response()->json([
                "message" => $result["message"]
            ],404);
        }
        
    }

    public function getDataUserEdit(Request $request){


        $data = $request->json()->all();

        $modelUsuario = new Usuario();
        $result = $modelUsuario->getDataUserEdit($data["id"]);

        if($result["val"]){
            return response()->json($result["usuario"],200);
        }else{
            return response()->json([
                "message" => "Usuario no disponible"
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

    public function viewCrudUsuario(Request $request){
        
        $user = Auth::user();
        /** @var \App\Models\DanielCore\Usuario $user */

        $modelUsuario = new Usuario();
        $modelAction = new Actions();

        $origins = $modelUsuario->getAllOrigin();
        $actions = $modelAction->getAllActions();
        $arrOrigin = $modelUsuario->getAllOrigin();
  

        $sesion_actions = $request->attributes->get('actions');        
        $actionId = $request->attributes->get('action_id');
        $menuService = new MenuService($sesion_actions, $actionId);
        $menu = $menuService->getMenuWeb();       

        return view('core::Usuario.usuario', [
            'arrOrigin' => $origins,
            'actions' => $actions,
            'menu' => $menu,
            'usuario' => $user,//aqui
        ]);
        
    }


}
