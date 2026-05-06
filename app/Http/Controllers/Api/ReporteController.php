<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SesionAsistencia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReporteController extends Controller
{
    /**
     * Historial de asistencias
     */
    public function historial(Request $request): JsonResponse
    {
        $request->validate([
            'desde'  => 'nullable|date',
            'hasta'  => 'nullable|date|after_or_equal:desde',

            'estado' => 'nullable|in:
                aprobada,
                rechazada_falta,
                rechazada_ubicacion,
                rechazada_dispositivo,
                pendiente',
        ]);

        $query = SesionAsistencia::with([
                'clase:id,nombre,fecha'
            ])
            ->where('user_id', $request->user()->id)
            ->whereIn('estado', [
                'completada',
                'cancelada'
            ])
            ->orderByDesc('hora_inicio_programada');

        if ($request->filled('desde')) {

            $query->whereDate(
                'hora_inicio_programada',
                '>=',
                $request->desde
            );
        }

        if ($request->filled('hasta')) {

            $query->whereDate(
                'hora_inicio_programada',
                '<=',
                $request->hasta
            );
        }

        if ($request->filled('estado')) {

            $query->where(
                'resultado_asistencia',
                $request->estado
            );
        }

        $sesiones = $query
            ->paginate(15)
            ->through(function ($s) {

                return [

                    'id' => $s->id,

                    'clase'
                        => $s->clase?->nombre,

                    'fecha'
                        => $s->clase?->fecha
                            ?->format('Y-m-d'),

                    'hora_entrada'
                        => $s->hora_entrada_real
                            ?->format('H:i:s'),

                    'hora_salida'
                        => $s->hora_salida_real
                            ?->format('H:i:s'),

                    'resultado'
                        => $s->resultado_asistencia,

                    'porcentaje'
                        => $s->getPorcentajeCumplimiento(),

                    'tiempo_valido_minutos'
                        => $s->tiempoValidoMinutos(),

                    'duracion_real_minutos'
                        => $s->getDuracionRealMinutos(),

                    'observaciones'
                        => $s->observaciones,
                ];
            });

        return response()->json($sesiones);
    }

    /**
     * Resumen estadístico
     */
    public function resumen(Request $request): JsonResponse
    {
        $stats = SesionAsistencia::where(
                'user_id',
                $request->user()->id
            )
            ->whereIn('estado', [
                'completada',
                'cancelada'
            ])
            ->selectRaw("
                COUNT(*) as total,

                SUM(
                    CASE
                        WHEN resultado_asistencia = 'aprobada'
                        THEN 1
                        ELSE 0
                    END
                ) as aprobadas,

                SUM(
                    CASE
                        WHEN resultado_asistencia LIKE 'rechazada_%'
                        THEN 1
                        ELSE 0
                    END
                ) as rechazadas,

                SUM(
                    CASE
                        WHEN resultado_asistencia = 'pendiente'
                        THEN 1
                        ELSE 0
                    END
                ) as pendientes
            ")
            ->first();

        $total = max(1, $stats->total);

        return response()->json([

            'total'
                => (int) $stats->total,

            'aprobadas'
                => (int) $stats->aprobadas,

            'rechazadas'
                => (int) $stats->rechazadas,

            'pendientes'
                => (int) $stats->pendientes,

            'porcentaje_asistencia'
                => round(
                    (($stats->aprobadas ?? 0) / $total) * 100,
                    1
                ),
        ]);
    }

    /**
     * Detalle completo de sesión
     */
    public function detalleSesion(
        Request $request,
        int $id
    ): JsonResponse {

        $sesion = SesionAsistencia::with([
                'clase:id,nombre,fecha',
                'registros'
            ])
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        return response()->json([

            'id' => $sesion->id,

            'clase'
                => $sesion->clase?->nombre,

            'fecha'
                => $sesion->clase?->fecha
                    ?->format('Y-m-d'),

            'resultado'
                => $sesion->resultado_asistencia,

            'estado'
                => $sesion->estado,

            'observaciones'
                => $sesion->observaciones,

            'hora_entrada'
                => $sesion->hora_entrada_real
                    ?->format('H:i:s'),

            'hora_salida'
                => $sesion->hora_salida_real
                    ?->format('H:i:s'),

            'duracion_real_minutos'
                => $sesion->getDuracionRealMinutos(),

            'porcentaje'
                => $sesion->getPorcentajeCumplimiento(),

            'tiempo_valido_minutos'
                => $sesion->tiempoValidoMinutos(),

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

            'registros'
                => $sesion->registros
                    ->sortBy('registrado_en')
                    ->values()
                    ->map(function ($r) {

                        return [

                            'tipo'
                                => $r->tipo,

                            'lat'
                                => $r->latitud,

                            'lng'
                                => $r->longitud,

                            'precision'
                                => $r->precision_metros,

                            'dentro_perimetro'
                                => $r->dentro_perimetro,

                            'precision_aceptable'
                                => $r->precision_aceptable,

                            'es_mock'
                                => $r->es_mock,

                            'es_root'
                                => $r->es_root,

                            'es_emulador'
                                => $r->es_emulador,

                            'gps_activado'
                                => $r->gps_activado,

                            'internet_activo'
                                => $r->internet_activo,

                            'bateria_porcentaje'
                                => $r->bateria_porcentaje,

                            'registrado_en'
                                => $r->registrado_en
                                    ?->format('Y-m-d H:i:s'),
                        ];
                    }),
        ]);
    }
}
