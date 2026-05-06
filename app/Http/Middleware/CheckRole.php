<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {

        $user = $request->user();

        if (!$user) {

            return response()->json([
                'error' => 'No autenticado'
            ], 401);
        }

        if (!in_array($user->rol, $roles)) {

            return response()->json([
                'error' => 'No tiene permisos para esta acción'
            ], 403);
        }

        return $next($request);
    }
}
