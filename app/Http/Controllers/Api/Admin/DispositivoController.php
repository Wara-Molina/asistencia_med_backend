<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dispositivo;
use App\Models\LogDesvinculacion;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DispositivoController extends Controller
{
    /**
     * Listar dispositivos
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([

            'activo'
                => 'nullable|boolean',

            'buscar'
                => 'nullable|string|max:100',
        ]);

        $query = Dispositivo::with([
            'usuario:id,name,email,codigo_institucional'
        ]);

        if ($request->filled('activo')) {

            $query->where(
                'activo',
                $request->boolean('activo')
            );
        }

        if ($request->filled('buscar')) {

            $buscar = $request->buscar;

            $query->whereHas('usuario', function ($q) use ($buscar) {

                $q->where('name', 'ilike', "%{$buscar}%")
                    ->orWhere('email', 'ilike', "%{$buscar}%")
                    ->orWhere(
                        'codigo_institucional',
                        'ilike',
                        "%{$buscar}%"
                    );
            });
        }

        return response()->json(
            $query
                ->orderByDesc('vinculado_en')
                ->paginate(20)
        );
    }

    /**
     * Desvincular dispositivo
     */
    public function desvincular(
        Request $request,
        int $userId
    ): JsonResponse {

        $data = $request->validate([

            'motivo'
                => 'required|string|max:200',

            'observaciones'
                => 'nullable|string|max:500',
        ]);

        $user = User::findOrFail($userId);

        $dispositivo = Dispositivo::where(
                'user_id',
                $userId
            )
            ->firstOrFail();

        // Registrar log
        LogDesvinculacion::create([

            'user_id'
                => $userId,

            'admin_id'
                => $request->user()->id,

            'device_id_anterior'
                => $dispositivo->device_id,

            'device_id_nuevo'
                => null,

            'motivo'
                => $data['motivo'],

            'observaciones'
                => $data['observaciones'] ?? null,

            'ip_solicitud'
                => $request->ip(),

            'ejecutado_en'
                => now(),
        ]);

        // Desactivar dispositivo
        $dispositivo->update([

            'activo' => false,
        ]);

        // Revocar tokens
        $user->tokens()->delete();

        return response()->json([

            'message'
                => 'Dispositivo desvinculado correctamente',

            'usuario'
                => $user->name,
        ]);
    }

    /**
     * Historial de desvinculaciones
     */
    public function historialDesvinculaciones(
        int $userId
    ): JsonResponse {

        User::findOrFail($userId);

        $logs = LogDesvinculacion::with([
                'admin:id,name'
            ])
            ->where('user_id', $userId)
            ->orderByDesc('ejecutado_en')
            ->get()
            ->map(function ($log) {

                return [

                    'fecha'
                        => $log->ejecutado_en
                            ?->format('Y-m-d H:i:s'),

                    'device_id_anterior'
                        => $log->device_id_anterior,

                    'device_id_nuevo'
                        => $log->device_id_nuevo,

                    'motivo'
                        => $log->motivo,

                    'observaciones'
                        => $log->observaciones,

                    'autorizado_por'
                        => $log->admin?->name,

                    'ip'
                        => $log->ip_solicitud,
                ];
            });

        return response()->json([

            'logs' => $logs
        ]);
    }
}
