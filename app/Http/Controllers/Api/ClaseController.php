<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Clase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClaseController extends Controller
{
    /**
     * Clases del día
     */
    public function hoy(Request $request): JsonResponse
    {
        $user = $request->user();

        $clases = Clase::with([
                'perimetro:id,nombre',
                'usuarios:id'
            ])
            ->whereHas('usuarios', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })
            ->activas()
            ->paraFecha(today()->toDateString())
            ->orderBy('hora_inicio')
            ->get()
            ->map(fn ($clase) =>
                $this->formatearClase($clase, $user->id)
            );

        return response()->json([
            'clases' => $clases
        ]);
    }

    /**
     * Todas las clases
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $clases = Clase::with([
                'perimetro:id,nombre',
                'usuarios:id'
            ])
            ->whereHas('usuarios', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })
            ->activas()
            ->orderByDesc('fecha')
            ->orderBy('hora_inicio')
            ->paginate(20);

        $clases->getCollection()->transform(
            fn ($clase) =>
                $this->formatearClase($clase, $user->id)
        );

        return response()->json($clases);
    }

    /**
     * Detalle de clase
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        $clase = Clase::with([
                'perimetro',
                'usuarios' => function ($q) use ($user) {
                    $q->where('users.id', $user->id);
                }
            ])
            ->findOrFail($id);

        if ($clase->usuarios->isEmpty()) {
            return response()->json([
                'error' => 'No inscrito en esta clase'
            ], 403);
        }

        $pivot = $clase->usuarios->first()?->pivot;

        return response()->json([

            'id'                  => $clase->id,
            'nombre'              => $clase->nombre,

            'fecha'               => $clase->fecha?->format('Y-m-d'),

            'hora_inicio'         => $clase->hora_inicio?->format('H:i'),
            'hora_fin'            => $clase->hora_fin?->format('H:i'),

            'tolerancia_minutos'  => $clase->tolerancia_entrada_minutos,

            'requiere_biometria'  => $clase->requiere_biometria,

            'intervalo_heartbeat' => $clase->intervalo_heartbeat_segundos,

            'umbral_aprobacion'   => $clase->umbral_aprobacion_porcentaje,

            'perimetro' => [

                'id'     => $clase->perimetro?->id,
                'nombre' => $clase->perimetro?->nombre,
            ],

            'mi_asistencia' => [

                'estado'        => $pivot?->estado_asistencia,
                'rol'           => $pivot?->rol,
                'justificacion' => $pivot?->justificacion,
            ],
        ]);
    }

    /**
     * Helper para frontend Flutter
     */
    private function formatearClase(Clase $clase, int $userId): array
    {
        $pivot = $clase->usuarios
            ->firstWhere('id', $userId)
            ?->pivot;

        return [

            'id'                => $clase->id,

            'nombre'            => $clase->nombre,

            'fecha'             => $clase->fecha?->format('Y-m-d'),

            'hora_inicio'       => $clase->hora_inicio?->format('H:i'),

            'hora_fin'          => $clase->hora_fin?->format('H:i'),

            'perimetro_id'      => $clase->perimetro_id,

            'perimetro_nombre'  => $clase->perimetro?->nombre,

            'requiere_biometria'
                                => $clase->requiere_biometria,

            'intervalo_heartbeat_segundos'
                                => $clase->intervalo_heartbeat_segundos,

            'umbral_aprobacion_porcentaje'
                                => $clase->umbral_aprobacion_porcentaje,

            'estado_asistencia'
                                => $pivot?->estado_asistencia
                                ?? 'pendiente',

            'rol'
                                => $pivot?->rol
                                ?? 'estudiante',
        ];
    }
}
