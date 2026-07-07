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
    public function handle(Request $request, Closure $next,int $actionId): Response
    {


        // Aquí validas si la acción está disponible
        $available = $this->isActionAvailable($actionId,$request);

        if(!$available) {
            response()->view('errors.403', [
                'message' => 'Acción no disponible.',
            ], 403);
        }

        return $next($request);
    }

    private function isActionAvailable(int $actionId,$request): bool
    {
        $actions = $request->session()->get('actions');
        Log::info(json_encode($actions, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        return true;
    }

}
