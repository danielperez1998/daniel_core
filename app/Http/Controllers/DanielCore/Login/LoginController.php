<?php

namespace App\Http\Controllers\DanielCore\Login;

use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\DanielCore\Usuario;
use Illuminate\Support\Facades\Log;

class LoginController
{
    public function showLogin(){
        if(Auth::check()) {
            $user = Auth::user();
            /** @var \App\Models\DanielCore\Usuario $user */


            return route("sistemHome");
        
        }else{

            $modelUsuario = new Usuario();
            $origins = $modelUsuario->getAllOrigin();
            return view('DanielCore.Login.login_origin',[
                'urlOriginal' => url()->full(),
                'arrOrigin' => $origins
            ]);
        }
    }

    public function loginValidate(Request $request)
    {

        $data = $request->json()->all();
        $modelUsuario = new Usuario();
        $origin = $modelUsuario->getOrigin($data["origen"]);

        if($origin){
            $user = null;
            if($origin->local){
                $user = $modelUsuario->localLoginValidate($data);
            }else{
                // logica segun el id de origen todos pueden ser diferentes por lo que no hay standar
                // aqui mismo puede auto cargar las acciones predeterminadas segun sea necesario
                // antes de cargar acciones predeterminadas conviene validar que el usuario sea nuevo
                if($origin->id == 2){
                    // origen Maestros
                    $user = $modelUsuario->MaestrosLoginValidate($data,$origin);
                }              
                
            }

            if($user){
                Log::info("aaaaaa");
                Log::info($user->id);
                Auth::login($user);
                $actions = $modelUsuario->getActions($user->id);
                session([
                    'passDate' => $user->fecha_password,
                    'actions' => $actions,
                ]);
                return response()->json([
                    'message' => "login exitoso",
                    'redirect' => session()->pull('url.intended', '/'),
                    'actions' => $actions,
                ],200);
            }
        }
        Log::info("final");
        return response()->json([
            'message' => "credenciales incorrectas",
        ],422);
    }

    public function logout()
    {
        Auth::logout();
        
        return response()->json([
            'message' => "sesion cerrada",
        ],200);
    }    
}
