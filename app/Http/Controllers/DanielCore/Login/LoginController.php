<?php

namespace App\Http\Controllers\DanielCore\Login;

use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class LoginController
{
    public function showLoginForm(){
        if(Auth::check()) {
            $user = Auth::user();
            /** @var \App\Models\Usuario $user */
            $menu = $user->getMenuUser($user->getRoleUser());
            return redirect($menu[0]["ruta"]);
        }else{
            return view('login.login',['urlOriginal' => url()->full()]);
        }
    }

    public function loginValidate(Request $request)
    {
        
        $user = Usuario::where('login_usuario', $request->input('login_usuario'))->orWhere('mail_usuario', $request->input('login_usuario'))->first();
        if($user){
            $inputPass = hash('sha256', $request->input('password_usuario'));
            $dbPass = bin2hex($user->password_usuario);
            if(strcasecmp($inputPass, $dbPass) === 0){
                Auth::login($user);
                $modelUsuario = new Usuario();
                $modelUsuario->getAuxUser();

                session(['passDate' => $user->fecha_password]);

                return response()->json([
                    'message' => "login exitoso",
                    'redirect' => session()->pull('url.intended', '/')
                ],200);

            }else{
                return response()->json([
                    'message' => "credenciales incorrectas",
                ],422);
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
