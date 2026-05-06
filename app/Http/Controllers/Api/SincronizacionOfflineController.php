<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RegistroUbicacion;
use App\Models\SesionAsistencia;
use App\Models\SincronizacionOffline;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SincronizacionOfflineController extends Controller
{
    /**
     * Sincronizar registros offline
     */
    public function sincronizar(Request $request): JsonResponse
    {
        $data = $request->validate([

            'sesion_id'
                => 'required|exists:sesiones_asistencia,id',

            'registros'
                => 'required|array|min:1|max:500',

            'registros.*.tipo'
                => 'required|in:entrada,heartbeat,salida',

            'registros.*.lat'
                => 'required|numeric|between:-90,90',

            'registros.*.lng'
                => 'required|numeric|between:-180,180',

            'registros.*.accuracy'
                => 'required|numeric|min:0|max:100',

            'registros.*.registrado_en'
                => 'required|date_format:Y-m-d H:i:s',

            'registros.*.es_mock'
                => 'nullable|boolean',

            'registros.*.es_root'
                => 'nullable|boolean',

            'registros.*.es_emulador'
                => 'nullable|boolean',

            'registros.*.gps_activado'
                => 'nullable|boolean',

            'registros.*.internet_activo'
                => 'nullable|boolean',

            'registros.*.bateria_porcentaje'
                => 'nullable|integer|min:0|max:100',
        ]);

        $sesion = SesionAsistencia::where(
                'id',
                $data['sesion_id']
            )
            ->where(
                'user_id',
                $request->user()->id
            )
            ->firstOrFail();

        // No aceptar sesiones canceladas
        if ($sesion->estado === 'cancelada') {

            return response()->json([
                'error' => 'Sesión cancelada'
            ], 422);
        }

        // Guardar lote recibido
        $lote = SincronizacionOffline::create([

            'sesion_id'
                => $sesion->id,

            'user_id'
                => $request->user()->id,

            'device_id'
                => $request->header('X-Device-ID'),

            'registros'
                => $data['registros'],

            'total_registros'
                => count($data['registros']),

            'recibido_en'
                => now(),
        ]);

        $procesados = 0;
        $rechazados = 0;
        $validos    = 0;
        $invalidos  = 0;

        DB::transaction(function () use (
            $data,
            $sesion,
            $lote,
            &$procesados,
            &$rechazados,
            &$validos,
            &$invalidos
        ) {

            // Evitar duplicados
            $existentes = RegistroUbicacion::where(
                    'sesion_id',
                    $sesion->id
                )
                ->pluck('registrado_en')
                ->map(fn ($t) =>
                    Carbon::parse($t)
                        ->format('Y-m-d H:i:s')
                )
                ->toArray();

            foreach ($data['registros'] as $reg) {

                $timestamp = Carbon::parse(
                    $reg['registrado_en']
                );

                // Duplicado
                if (
                    in_array(
                        $timestamp->format('Y-m-d H:i:s'),
                        $existentes
                    )
                ) {

                    $rechazados++;
                    continue;
                }

                // GPS falso
                if ($reg['es_mock'] ?? false) {

                    $rechazados++;
                    continue;
                }

                // Validar con PostGIS
                $dentro = DB::table('perimetros')
                    ->where('id', $sesion->perimetro_id)
                    ->whereRaw("
                        ST_Contains(
                            geocerca,
                            ST_SetSRID(
                                ST_MakePoint(?, ?),
                                4326
                            )
                        )
                    ", [
                        $reg['lng'],
                        $reg['lat']
                    ])
                    ->exists();

                $precisionOk =
                    $reg['accuracy'] <= 20;

                $esValido =
                    $dentro &&
                    $precisionOk;

                RegistroUbicacion::create([

                    'sesion_id'
                        => $sesion->id,

                    'tipo'
                        => $reg['tipo'],

                    'latitud'
                        => $reg['lat'],

                    'longitud'
                        => $reg['lng'],

                    'precision_metros'
                        => $reg['accuracy'],

                    'dentro_perimetro'
                        => $dentro,

                    'precision_aceptable'
                        => $precisionOk,

                    'es_mock'
                        => $reg['es_mock'] ?? false,

                    'es_root'
                        => $reg['es_root'] ?? false,

                    'es_emulador'
                        => $reg['es_emulador'] ?? false,

                    'gps_activado'
                        => $reg['gps_activado'] ?? true,

                    'internet_activo'
                        => $reg['internet_activo'] ?? true,

                    'bateria_porcentaje'
                        => $reg['bateria_porcentaje'] ?? null,

                    'registrado_en'
                        => $timestamp,

                    'metadata' => [
                        'origen' => 'offline_sync'
                    ],
                ]);

                // Solo contar heartbeats
                if ($reg['tipo'] === 'heartbeat') {

                    $sesion->increment(
                        'heartbeats_recibidos'
                    );

                    if ($esValido) {

                        $sesion->increment(
                            'heartbeats_validos_dentro_perimetro'
                        );

                        $sesion->increment(
                            'tiempo_valido_segundos',
                            $sesion->intervalo_heartbeat_esperado
                        );

                        $validos++;

                    } else {

                        $sesion->increment(
                            'heartbeats_invalidos_fuera_perimetro'
                        );

                        $sesion->increment(
                            'tiempo_fuera_perimetro_segundos',
                            $sesion->intervalo_heartbeat_esperado
                        );

                        $invalidos++;
                    }
                }

                $procesados++;

                $existentes[] =
                    $timestamp->format('Y-m-d H:i:s');
            }

            // Actualizar lote
            $lote->update([

                'registros_procesados'
                    => $procesados,

                'registros_rechazados'
                    => $rechazados,

                'estado'
                    => $rechazados === 0
                        ? 'procesado'
                        : 'procesado_parcial',

                'procesado_en'
                    => now(),
            ]);

            // Re-evaluar asistencia
            if ($sesion->estado === 'completada') {

                $sesion->refresh();

                $resultado =
                    $sesion->cumpleUmbral()
                        ? 'aprobada'
                        : 'rechazada_falta';

                $sesion->update([

                    'resultado_asistencia'
                        => $resultado,

                    'observaciones'
                        => 'Reevaluado tras sincronización offline',
                ]);
            }
        });

        return response()->json([

            'message'
                => 'Sincronización completada',

            'procesados'
                => $procesados,

            'rechazados'
                => $rechazados,

            'validos'
                => $validos,

            'invalidos'
                => $invalidos,
        ]);
    }

    /**
     * Sesiones disponibles para sincronizar
     */
    public function sesionesParaSincronizar(
        Request $request
    ): JsonResponse {

        $sesiones = SesionAsistencia::where(
                'user_id',
                $request->user()->id
            )
            ->whereIn('estado', [
                'activa',
                'completada'
            ])
            ->where(
                'hora_inicio_programada',
                '>=',
                now()->subHours(24)
            )
            ->with('clase:id,nombre')
            ->get()
            ->map(function ($s) {

                return [

                    'sesion_id'
                        => $s->id,

                    'clase'
                        => $s->clase?->nombre,

                    'estado'
                        => $s->estado,

                    'resultado'
                        => $s->resultado_asistencia,

                    'porcentaje'
                        => $s->getPorcentajeCumplimiento(),

                    'tiempo_valido_minutos'
                        => $s->tiempoValidoMinutos(),

                    'hora_inicio'
                        => $s->hora_inicio_programada
                            ?->format('H:i'),

                    'hora_fin'
                        => $s->hora_fin_programada
                            ?->format('H:i'),
                ];
            });

        return response()->json([
            'sesiones' => $sesiones
        ]);
    }
}
