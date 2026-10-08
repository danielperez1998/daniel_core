<?php

namespace App\Core\Controllers\Web;


use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Core\Models\Usuario;
use Illuminate\Support\Facades\RateLimiter;


class LoginController
{

    public function home(){
        $user = Auth::user();
        /** @var \App\Models\DanielCore\Usuario $user */


        $modelUsuario = new Usuario();

        $systems = $modelUsuario->getSystems($user->id);

        return view('core::Home.home',[
            'systems' => $systems,
            'usuario' => $user,
        ]);
    }

    public function showLogin(){
  
        if(Auth::check()) {
            $user = Auth::user();
            /** @var \App\Models\DanielCore\Usuario $user */

            return redirect()->route('home');
        }else{

            $modelUsuario = new Usuario();
            $origins = $modelUsuario->getAllOrigin();

            return view('core::Login.login_origin', [
                'arrOrigin' => $origins
            ]);
        }
    }

    public function loginValidate(Request $request){

        $ip = $request->ip();
        $key = 'login-web:' . $ip;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            return response()->json([
                'message' => 'Demasiados intentos. Intenta nuevamente más tarde.',
                'retry_after' => $seconds,
            ], 429);
        }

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
                // lo importante es retornar el usuario eloquent local 
                if($origin->id == 2){
                    // origen Maestros
                    $user = $modelUsuario->MaestrosLoginValidate($data,$origin);
                }
            }

            if($user?->activo){
                
                RateLimiter::clear($key);

                Auth::login($user);
                $request->session()->regenerate();
                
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
        
        RateLimiter::hit($key, 60);

        return response()->json([
            'message' => "credenciales incorrectas",
        ],422);
    }

    public function logout(Request $request){

        $data = $request->json()->all();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken(); 

        return response()->json([
            'message' => "sesion cerrada",
        ],200);
    }    



}
