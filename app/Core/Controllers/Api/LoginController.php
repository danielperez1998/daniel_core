<?php

namespace App\Core\Controllers\Api;


use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Request;
use App\Core\Models\Usuario;
use App\Core\Models\Notificacion;


class LoginController
{
    public function registrarTokenFmc(Request $request){
        
        $request->validate([
            'tokenDispositivo' => ['required', 'string'],
            'plataforma' => ['required', 'string'],
            'app' => ['required', 'string'],
        ]);
        $data = $request->json()->all();
        $modelNotificacion = new Notificacion();

        $app = $modelNotificacion->getAppByCodigo($data["app"]);
        if(!$app){
            return response()->json([
                'message' => 'app no válida',
            ], 422);
        }

        $user = Auth::user();
        $registroResult = $modelNotificacion->registrarTokenDispositivo($user->id,$data["tokenDispositivo"],$data["plataforma"],$app->id);

        if($registroResult["val"]){
            return response()->json([
                'message' => 'tokenFmc registrado',
            ], 200);
        }else{
            return response()->json([
                'message' => $registroResult["message"],
            ], 409);            
        }

    }

    public function tokenRefresh(Request $request){
        $user = $request->user();
        $tokenActual = $user->currentAccessToken();

        $accessToken = $user->createToken(
            'mobile-app',
            ['*'],
            now()->addDays(14)
        );

        // El token anterior deja de servir
        $tokenActual->delete();

        return response()->json([
            'message' => 'token renovado',
            'token' => $accessToken->plainTextToken,
            'expires_at' => $accessToken->accessToken->expires_at->utc()->toIso8601ZuluString(),
        ], 200);
    }

    public function loginAppValidate(Request $request){

        $ip = $request->ip();
        $key = 'login-app:' . $ip;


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
                    $user = $modelUsuario->MaestrosLoginValidate($data,$origin,false);
                }
            }

            if($user?->activo){
                RateLimiter::clear($key);


                $accessToken = $user->createToken(
                    'mobile-app',
                    ['*'],
                    now()->addDays(14)
                );

                $token = $accessToken->plainTextToken;
                $id = $accessToken->accessToken->id;

                $actions = $modelUsuario->getActions($user->id);
                


                $modelUsuario->sanctumSetSessionData($id,[
                    'actions' => $actions,                    
                    'user' => $user,                    
                ]);

                return response()->json([
                    'message' => 'login exitoso',
                    'token' => $token,
                    'user' => $user,
                    'actions' => $actions,
                    'expires_at' => $accessToken->accessToken->expires_at->utc()->toIso8601ZuluString(),
                ], 200);

            }

        }

        RateLimiter::hit($key, 60);

        return response()->json([
            'message' => "credenciales incorrectas",
        ],422);
    }    

    public function logoutApp(Request $request){

        $request->validate([
            'fmcToken' => ['required', 'string'],
        ]);

        $user = Auth::user();
        /** @var \App\Models\DanielCore\Usuario $user */


        $data = $request->json()->all();

        $modelNotificacion = new Notificacion();
        $modelNotificacion->deleteFmcToken($data["fmcToken"],$user->id);

        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'sesion cerrada',
        ], 200);
    }

}
