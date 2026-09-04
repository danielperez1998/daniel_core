<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Action
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, int $actionId): Response
    {
        $available = $this->isActionAvailable($actionId, $request);

        if (! $available) {

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Acción no disponible.',
                ], 403);
            }

            return response()->view('DanielCore.Error.error_view', [
                'message' => 'Acción no disponible.',
                'code' => 403,
            ], 403);
        }
        
        $this->addDataToRequest($request);

        return $next($request);
    }

    private function isActionAvailable(int $actionId,$request): bool
    {

        $actions = [];

        if ($request->user()) {
            // Viene autenticado por Sanctum
            $token = $request->user()->currentAccessToken();
            if ($token) {
                $session_data = json_decode($token->session_data, true);
                $actions = $session_data['actions'] ?? [];
            }else {
                $actions = $request->session()->get('actions', []);
            }
        }

        return collect($actions)->contains('id', $actionId);
    }

    private function addDataToRequest($request): void{
        $actions = [];
        $menu = [];
        $passDate = null;

        if ($request->user()) {
            $token = $request->user()->currentAccessToken();
            if ($token) {
                $sessionData = json_decode($token->session_data, true);

                $actions = $sessionData['actions'] ?? [];
                $menu = $sessionData['menu'] ?? [];
                $passDate = $sessionData['passDate'] ?? null;
            } else {
                $actions = $request->session()->get('actions', []);
                $menu = $request->session()->get('menu', []);
                $passDate = $request->session()->get('passDate', null);
            }
        }

        $request->attributes->set('actions', $actions);
        $request->attributes->set('menu', $actions);
        $request->attributes->set('passDate', $passDate);

    }    


}
