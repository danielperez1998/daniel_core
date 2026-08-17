<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Log;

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


        Log::info(json_encode($actions, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        Log::info($actionId);


        return collect($actions)->contains('id', $actionId);
    }


}
