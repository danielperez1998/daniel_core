<?php

namespace App\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Action
{
    /**
     * Handle an incoming request.
     *
     * Acepta una o varias acciones (Action:4 o Action:4,5): basta con tener una.
     * action_id queda con la primera acción de la lista que el usuario tenga.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, int ...$actionIds): Response
    {
        $actionId = null;
        foreach ($actionIds as $id) {
            if ($this->isActionAvailable($id, $request)) {
                $actionId = $id;
                break;
            }
        }

        if ($actionId === null) {

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Acción no disponible.',
                ], 403);
            }

            return response()->view('core::Error.error_view', [
                'title' => 'Acción no disponible',
                'message' => 'No tienes permisos para realizar esta acción.',
                'backUrl' => url()->previous(),
                'backText' => 'Volver',
                'code' => 403,
            ], 403);
        }
        
        $this->addDataToRequest($request,$actionId);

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

    private function addDataToRequest($request,$actionId): void{
        $actions = [];
        if ($request->user()) {
            $token = $request->user()->currentAccessToken();
            if ($token) {
                $sessionData = json_decode($token->session_data, true);
                $actions = $sessionData['actions'] ?? [];
                $passDate = $sessionData['passDate'] ?? null;
            } else {
                $actions = $request->session()->get('actions', []);
                $passDate = $request->session()->get('passDate', null);
            }
        }
        $request->attributes->set('actions', $actions);
        $request->attributes->set('action_id', $actionId);
    }    


}
