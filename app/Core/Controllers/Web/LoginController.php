<?php

namespace App\Core\Controllers\Web;


use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Core\Models\Usuario;

class LoginController
{


    public function sinPermisos(){
        
        $user = Auth::user();
        /** @var \App\Models\DanielCore\Usuario $user */


        $modelUsuario = new Usuario();
        
        $menu = $modelUsuario->getMenu($user->id);
        $actions = $modelUsuario->getActions($user->id);
        
        session([
            'actions' => $actions,
            'menu' => $menu,
        ]);


        if ($menu && $menu->isNotEmpty()) {
            return redirect()->route($menu->first()->route);
        }

        return view('core::Error.sin_permisos');
    }

    public function showLogin(){
        if(Auth::check()) {
            $user = Auth::user();
            /** @var \App\Models\DanielCore\Usuario $user */
            
            $menu = session('menu');
            
            
            if ($menu && $menu->isNotEmpty()) {
                
                return redirect()->route($menu->first()->route); 
                // aqui validar si esta en web o no, la db debe tener que tipo de menu es
            }
            
            return redirect()->route('sinPermisos');

        }else{

            $modelUsuario = new Usuario();
            $origins = $modelUsuario->getAllOrigin();

            return view('core::Login.login_origin', [
                'arrOrigin' => $origins
            ]);
        }
    }

    public function loginAppValidate(Request $request){

        $ip = $request->ip();
        $key = 'login-app:' . $ip;

        logger()->info('Intentos: ' . RateLimiter::attempts($key));

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            return response()->json([
                'message' => 'Demasiados intentos. Intenta nuevamente más tarde.',
                'retry_after' => $seconds,
            ], 429);
        }

        $request->validate([
            'login' => ['required', 'string'],
            'origen' => ['required', 'integer'],
            'pass' => ['required', 'string'],
            'tokenDispositivo' => ['required', 'string'],
            'plataforma' => ['required', 'string'],
        ]);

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

                $registroResult = $modelUsuario->registrarTokenDispositivo($user->id,$data["tokenDispositivo"],$data["plataforma"]);
                
                if($registroResult["val"]){
                    $accessToken = $user->createToken('mobile-app');
    
                    $token = $accessToken->plainTextToken;
                    $id = $accessToken->accessToken->id;
    
                    $actions = $modelUsuario->getActions($user->id);
                    $menu = $modelUsuario->getMenu($user->id);
    
                    $modelUsuario->sanctumSetSessionData($id,[
                        'actions' => $actions,
                        'menu' => $menu,                    
                        'user' => $user,                    
                    ]);
    
                    return response()->json([
                        'message' => 'login exitoso',
                        'token' => $token,
                        'user' => $user,
                        'actions' => $actions,
                        'menu' => $menu,
                    ], 200);
                }else{
                    return response()->json([
                        'message' => $registroResult["message"],
                    ],422);
                }


            }


        }

        RateLimiter::hit($key, 60);

        return response()->json([
            'message' => "credenciales incorrectas",
        ],422);
    }    


    public function loginValidate(Request $request){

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
                Auth::login($user);

                $actions = $modelUsuario->getActions($user->id);
                $menu = $modelUsuario->getMenu($user->id);
                
                session([
                    'passDate' => $user->fecha_password,
                    'actions' => $actions,
                    'menu' => $menu,
                ]);

                return response()->json([
                    'message' => "login exitoso",
                    'redirect' => session()->pull('url.intended', '/'),
                    'actions' => $actions,
                    'menu' => $menu,
                ],200);
            }
        }

        return response()->json([
            'message' => "credenciales incorrectas",
        ],422);
    }

    public function logout(Request $request){

        $data = $request->json()->all();

        Auth::logout();
        
        return response()->json([
            'message' => "sesion cerrada",
        ],200);
    }    

    public function logoutApp(Request $request){

        $request->validate([
            'fmcToken' => ['required', 'string'],
        ]);

        $user = Auth::user();
        /** @var \App\Models\DanielCore\Usuario $user */


        $data = $request->json()->all();

        $modelUsuario = new Usuario();
        $modelUsuario->deleteFmcToken($data["fmcToken"],$user->id);

        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'sesion cerrada',
        ], 200);
    }


}
