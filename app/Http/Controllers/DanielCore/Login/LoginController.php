<?php

namespace App\Http\Controllers\DanielCore\Login;

use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\DanielCore\Usuario;

class LoginController
{
    public function showLogin(){
        if(Auth::check()) {
            $user = Auth::user();
            /** @var \App\Models\DanielCore\Usuario $user */


            $menu = $user->getMenuUser($user->getRoleUser());
            return redirect($menu[0]["ruta"]);
        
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

        $modelUsuario = new Usuario();
        $origin = $modelUsuario->getOrigin($request->input('origen_usuario'));
        
        if($origin){
            if($origin->local){

                $user = Usuario::
                    where(function ($q) use ($request) {
                        $q->where('login', $request->input('login_usuario'))
                            ->orWhere('email', $request->input('login_usuario'));
                    })
                    ->where('fk_origin', $request->input('origen_usuario'))
                    ->first();
        
                if($user){
                    $inputPass = hash('sha256', $request->input('password_usuario'));
                    $dbPass = bin2hex($user->pass);
                    if(strcasecmp($inputPass, $dbPass) === 0){
                        
                        Auth::login($user);
        
                        $actions = $modelUsuario->getActions();
        
                        session([
                            'passDate' => $user->fecha_password,
                            'actions' => $actions,
                        ]);
        
                        return response()->json([
                            'message' => "login exitoso",
                            'redirect' => session()->pull('url.intended', '/'),
                            'actions' => $actions,
                        ],200);
        
                    }else{
                        return response()->json([
                            'message' => "credenciales incorrectas",
                        ],422);
                    }
                }

            }else{
                // logica pesada core

            }

        }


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
