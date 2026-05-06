<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Clase;
use App\Models\SesionAsistencia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AsistenciaController extends Controller
{
    /**
     * Reporte completo de asistencia de una clase
     */
    public function reporteClase(int $claseId): JsonResponse
    {
        $clase = Clase::with([
                'usuarios:id,name,email,codigo_institucional',
                'perimetro:id,nombre'
            ])
            ->findOrFail($claseId);

        $usuarios = $clase->usuarios->map(function ($user) use ($claseId) {

            $sesion = SesionAsistencia::where(
                    'user_id',
                    $user->id
                )
                ->where(
                    'clase_id',
                    $claseId
                )
                ->where(
                    'estado',
                    'completada'
                )
                ->latest()
                ->first();

            return [

                'usuario_id'
                    => $user->id,

                'nombre'
                    => $user->name,

                'email'
                    => $user->email,

                'codigo_institucional'
                    => $user->codigo_institucional,

                'rol'
                    => $user->pivot->rol,

                'estado_asistencia'
                    => $user->pivot->estado_asistencia,

                'justificacion'
                    => $user->pivot->justificacion,

                'sesion' => $sesion ? [

                    'id'
                        => $sesion->id,

                    'entrada'
                        => $sesion->hora_entrada_real
                            ?->format('H:i:s'),

                    'salida'
                        => $sesion->hora_salida_real
                            ?->format('H:i:s'),

                    'porcentaje'
                        => $sesion->getPorcentajeCumplimiento(),

                    'tiempo_valido_minutos'
                        => $sesion->tiempoValidoMinutos(),

                    'duracion_real_minutos'
                        => $sesion->getDuracionRealMinutos(),

                    'resultado'
                        => $sesion->resultado_asistencia,

                    'estado'
                        => $sesion->estado,

                    'heartbeats' => [

                        'esperados'
                            => $sesion->total_heartbeats_esperados,

                        'recibidos'
                            => $sesion->heartbeats_recibidos,

                        'validos'
                            => $sesion->heartbeats_validos_dentro_perimetro,

                        'invalidos'
                            => $sesion->heartbeats_invalidos_fuera_perimetro,
                    ],

                ] : null,
            ];
        });

        return response()->json([

            'clase' => [

                'id'
                    => $clase->id,

                'nombre'
                    => $clase->nombre,

                'fecha'
                    => $clase->fecha
                        ?->format('Y-m-d'),

                'perimetro'
                    => $clase->perimetro?->nombre,
            ],

            'usuarios'
                => $usuarios,

            'resumen' => [

                'total'
                    => $usuarios->count(),

                'presentes'
                    => $usuarios
                        ->where('estado_asistencia', 'presente')
                        ->count(),

                'ausentes'
                    => $usuarios
                        ->where('estado_asistencia', 'ausente')
                        ->count(),

                'justificados'
                    => $usuarios
                        ->where('estado_asistencia', 'justificado')
                        ->count(),

                'pendientes'
                    => $usuarios
                        ->where('estado_asistencia', 'pendiente')
                        ->count(),
            ],
        ]);
    }

    /**
     * Justificar ausencia
     */
    public function justificar(
        Request $request,
        int $claseId,
        int $userId
    ): JsonResponse {

        $data = $request->validate([
            'justificacion'
                => 'required|string|max:500',
        ]);

        $clase = Clase::findOrFail($claseId);

        $inscrito = $clase->usuarios()
            ->where('users.id', $userId)
            ->exists();

        if (!$inscrito) {

            return response()->json([
                'error' => 'Usuario no inscrito'
            ], 404);
        }

        $clase->usuarios()->updateExistingPivot(
            $userId,
            [

                'estado_asistencia'
                    => 'justificado',

                'justificacion'
                    => $data['justificacion'],

                'justificado_por'
                    => $request->user()->id,
            ]
        );

        return response()->json([
            'message' => 'Ausencia justificada'
        ]);
    }

    /**
     * Cerrar sesiones huérfanas
     */
    public function cerrarSesionesHuerfanas(
        Request $request
    ): JsonResponse {

        $data = $request->validate([
            'clase_id'
                => 'required|exists:clases,id',
        ]);

        $sesiones = SesionAsistencia::where(
                'clase_id',
                $data['clase_id']
            )
            ->where(
                'estado',
                'activa'
            )
            ->get();

        $cerradas = 0;

        foreach ($sesiones as $sesion) {

            DB::transaction(function () use (
                $sesion,
                &$cerradas
            ) {

                $resultado =
                    $sesion->cumpleUmbral()
                        ? 'aprobada'
                        : 'rechazada_falta';

                $sesion->update([

                    'estado'
                        => 'completada',

                    'hora_salida_real'
                        => now(),

                    'resultado_asistencia'
                        => $resultado,

                    'observaciones'
                        => trim(
                            ($sesion->observaciones ?? '') .
                            ' [Cerrada manualmente por administrador]'
                        ),
                ]);

                $cerradas++;
            });
        }

        return response()->json([

            'message'
                => "Se cerraron {$cerradas} sesión(es)",

            'cerradas'
                => $cerradas,
        ]);
    }
}
