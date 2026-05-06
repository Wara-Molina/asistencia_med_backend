<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DispositivoController extends Controller
{
    /**
     * Información del dispositivo vinculado
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        $dispositivo = $user->dispositivo;

        if (!$dispositivo) {

            return response()->json([
                'error' => 'No existe dispositivo vinculado'
            ], 404);
        }

        return response()->json([

            'device_id' => $dispositivo->device_id,

            'modelo' => $dispositivo->modelo,

            'fabricante' => $dispositivo->fabricante,

            'version_android' => $dispositivo->version_android,

            'version_app' => $dispositivo->version_app,

            'firebase_token' => $dispositivo->firebase_token,

            'ultimo_login_ip' => $dispositivo->ultimo_login_ip,

            'ultimo_login_at'
                => $dispositivo->ultimo_login_at
                    ?->format('Y-m-d H:i:s'),

            'ultima_sincronizacion_info'
                => $dispositivo->ultima_sincronizacion_info
                    ?->format('Y-m-d H:i:s'),

            'vinculado_en'
                => $dispositivo->vinculado_en
                    ?->format('Y-m-d H:i:s'),

            'activo' => $dispositivo->activo,
        ]);
    }
}
