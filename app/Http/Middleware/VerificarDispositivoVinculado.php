<?php

namespace App\Http\Middleware;

use App\Models\Dispositivo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerificarDispositivoVinculado
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {

        $user = $request->user();

        if (!$user) {

            return response()->json([
                'error' => 'No autenticado'
            ], 401);
        }

        $deviceId = $request->header('X-Device-ID');

        if (!$deviceId) {

            return response()->json([
                'error' => 'Falta identificador de dispositivo'
            ], 400);
        }

        $dispositivo = Dispositivo::where(
                'user_id',
                $user->id
            )
            ->first();

        if (!$dispositivo) {

            return response()->json([
                'error' => 'Usuario sin dispositivo vinculado'
            ], 403);
        }

        // Verificar dispositivo activo
        if (!$dispositivo->activo) {

            return response()->json([
                'error' => 'Dispositivo desactivado'
            ], 403);
        }

        // Verificar device ID
        if (
            $dispositivo->device_id !== $deviceId
        ) {

            return response()->json([
                'error' => 'Dispositivo no autorizado'
            ], 403);
        }

        // Actualizar metadata
        $dispositivo->update([

            'ultima_sincronizacion_info'
                => now(),

            'modelo'
                => $request->header('X-Device-Modelo')
                    ?? $dispositivo->modelo,

            'version_android'
                => $request->header('X-Device-Android')
                    ?? $dispositivo->version_android,

            'version_app'
                => $request->header('X-Device-AppVersion')
                    ?? $dispositivo->version_app,
        ]);

        return $next($request);
    }
}
