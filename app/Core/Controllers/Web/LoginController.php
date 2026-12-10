<?php

namespace App\Core\Controllers\Web;


use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Core\Models\Usuario;
use Illuminate\Support\Facades\RateLimiter;


class LoginController
{

    // /home de la raiz: el home vive en la spa del core
    public function home(){
        return redirect()->to('/core/app/home');
    }

    // sistemas a los que el usuario de la sesion tiene al menos una accion
    public function getSistemas(){
        $user = Auth::user();
        /** @var \App\Core\Models\Usuario $user */

        $modelUsuario = new Usuario();

        return response()->json([
            'sistemas' => $modelUsuario->getSystems($user->id),
        ],200);
    }

    // /login de la raiz: el login vive en la spa del core
    public function showLogin(){
        return redirect()->route('coreAppLogin');
    }

    // /core/app/login: spa del core sin sesion
    public function viewLoginSpa(){

        if(Auth::check()) {
            return redirect()->route('home');
        }

        // no-store: el navegador no guarda la spa en cache ni en bfcache; al volver atras la pide de nuevo
        return response()->view('core::Spa.app', [
            'sesion' => null,
        ])->header('Cache-Control', 'no-store, private');
    }

    // vista de la spa del core con sesion: la usan /app/{any?} y las rutas /app/<seccion>/{any?} de cada Action
    public function viewSpa(){
        $user = Auth::user();
        /** @var \App\Core\Models\Usuario $user */

        // no-store: el navegador no guarda la spa en cache ni en bfcache; al volver atras la pide de nuevo
        return response()->view('core::Spa.app', [
            'sesion' => [
                'usuario' => $user->only(['id', 'nombre', 'email']), // solo lo que la UI necesita
                'acciones' => session('actions', []),
            ],
        ])->header('Cache-Control', 'no-store, private');
    }

    public function getOrigenes(){

        $modelUsuario = new Usuario();

        return response()->json([
            'origenes' => $modelUsuario->getOrigenesLogin(),
        ],200);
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
                    $user = $modelUsuario->MaestrosLoginValidate($data,$origin,false);
                }
            }

            if($user?->activo){
                
                RateLimiter::clear($key);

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
        
        RateLimiter::hit($key, 60);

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



}
