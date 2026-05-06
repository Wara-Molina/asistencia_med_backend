<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Clase;
use App\Models\RegistroUbicacion;
use App\Models\SesionAsistencia;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AsistenciaController extends Controller
{
    /**
     * Validar si un punto está dentro del polígono PostGIS
     */
    private function validarDentroPerimetro(
        float $lat,
        float $lng,
        float $accuracy,
        ?int $perimetroId = null
    ): array {

        $precisionOk = $accuracy <= 20;

        $query = DB::table('perimetros')
            ->where('activo', true);

        if ($perimetroId) {
            $query->where('id', $perimetroId);
        }

        $perimetro = $query->first();

        if (!$perimetro) {
            return [
                'dentro'       => false,
                'precision_ok' => false,
                'perimetro_id' => null,
            ];
        }

        $dentro = DB::table('perimetros')
            ->where('id', $perimetro->id)
            ->whereRaw("
                ST_Contains(
                    geocerca,
                    ST_SetSRID(
                        ST_MakePoint(?, ?),
                        4326
                    )
                )
            ", [$lng, $lat])
            ->exists();

        return [
            'dentro'       => $dentro && $precisionOk,
            'precision_ok' => $precisionOk,
            'perimetro_id' => $perimetro->id,
        ];
    }

    /**
     * Combinar fecha + hora
     */
    private function combinarFechaHora(Carbon $fecha, string $hora): Carbon
    {
        return Carbon::parse($hora)->setDate(
            $fecha->year,
            $fecha->month,
            $fecha->day
        );
    }

    /**
     * Registrar entrada
     */
    public function entrada(Request $request)
    {
        $data = $request->validate([
            'clase_id'      => 'required|exists:clases,id',
            'lat'           => 'required|numeric|between:-90,90',
            'lng'           => 'required|numeric|between:-180,180',
            'accuracy'      => 'required|numeric|min:0|max:100',

            'es_mock'       => 'nullable|boolean',
            'es_root'       => 'nullable|boolean',
            'es_emulador'   => 'nullable|boolean',
            'gps_activado'  => 'nullable|boolean',
            'internet_activo'=> 'nullable|boolean',
            'bateria_porcentaje' => 'nullable|integer|min:0|max:100',
        ]);

        if ($data['es_mock'] ?? false) {
            return response()->json([
                'error' => 'GPS falso detectado'
            ], 403);
        }

        $clase = Clase::with('perimetro')->findOrFail($data['clase_id']);

        $ahora = now();

        $horaInicio = $this->combinarFechaHora(
            $clase->fecha,
            $clase->hora_inicio->format('H:i:s')
        );

        $horaFin = $this->combinarFechaHora(
            $clase->fecha,
            $clase->hora_fin->format('H:i:s')
        );

        $ventanaMin = $clase->tolerancia_entrada_minutos;

        $ventanaDesde = $horaInicio->copy()->subMinutes($ventanaMin);
        $ventanaHasta = $horaInicio->copy()->addMinutes($ventanaMin);

        if ($ahora->lt($ventanaDesde) || $ahora->gt($ventanaHasta)) {

            return response()->json([
                'error' => 'Fuera de ventana permitida'
            ], 422);
        }

        $validacion = $this->validarDentroPerimetro(
            $data['lat'],
            $data['lng'],
            $data['accuracy'],
            $clase->perimetro_id
        );

        if (!$validacion['dentro']) {
            return response()->json([
                'error' => 'Fuera del perímetro autorizado'
            ], 422);
        }

        $sesionActiva = SesionAsistencia::where('user_id', $request->user()->id)
            ->where('estado', 'activa')
            ->first();

        if ($sesionActiva) {
            return response()->json([
                'error' => 'Ya tiene una sesión activa'
            ], 409);
        }

        $duracionSegundos = $horaInicio->diffInSeconds($horaFin);

        $sesion = SesionAsistencia::create([
            'user_id'                          => $request->user()->id,
            'clase_id'                         => $clase->id,
            'perimetro_id'                     => $clase->perimetro_id,

            'device_id'                        => $request->header('X-Device-ID'),

            'hora_inicio_programada'           => $horaInicio,
            'hora_fin_programada'              => $horaFin,

            'tolerancia_entrada_minutos'       => $ventanaMin,

            'latitud_entrada'                  => $data['lat'],
            'longitud_entrada'                 => $data['lng'],
            'precision_entrada'                => $data['accuracy'],

            'hora_entrada_real'                => $ahora,

            'intervalo_heartbeat_esperado'     => $clase->intervalo_heartbeat_segundos,

            'total_heartbeats_esperados'       => ceil(
                $duracionSegundos /
                $clase->intervalo_heartbeat_segundos
            ),

            'umbral_aprobacion_porcentaje'     => $clase->umbral_aprobacion_porcentaje,

            'estado'                           => 'activa',
            'resultado_asistencia'             => 'pendiente',

            'tiempo_valido_segundos'           => 0,
            'tiempo_fuera_perimetro_segundos'  => 0,
        ]);

        RegistroUbicacion::create([
            'sesion_id'            => $sesion->id,
            'tipo'                 => 'entrada',

            'latitud'              => $data['lat'],
            'longitud'             => $data['lng'],

            'precision_metros'     => $data['accuracy'],

            'dentro_perimetro'     => true,
            'precision_aceptable'  => true,

            'es_mock'              => $data['es_mock'] ?? false,
            'es_root'              => $data['es_root'] ?? false,
            'es_emulador'          => $data['es_emulador'] ?? false,

            'gps_activado'         => $data['gps_activado'] ?? true,
            'internet_activo'      => $data['internet_activo'] ?? true,

            'bateria_porcentaje'   => $data['bateria_porcentaje'] ?? null,

            'registrado_en'        => now(),
        ]);

        return response()->json([
            'message'   => 'Entrada registrada',
            'sesion_id' => $sesion->id,
        ]);
    }

    /**
     * Heartbeat
     */
    public function heartbeat(Request $request)
    {
        $data = $request->validate([
            'lat'           => 'required|numeric',
            'lng'           => 'required|numeric',
            'accuracy'      => 'required|numeric',

            'es_mock'       => 'nullable|boolean',
            'es_root'       => 'nullable|boolean',
            'es_emulador'   => 'nullable|boolean',
            'gps_activado'  => 'nullable|boolean',
            'internet_activo'=> 'nullable|boolean',
            'bateria_porcentaje' => 'nullable|integer|min:0|max:100',
        ]);

        $sesion = SesionAsistencia::where('user_id', $request->user()->id)
            ->where('estado', 'activa')
            ->firstOrFail();

        $validacion = $this->validarDentroPerimetro(
            $data['lat'],
            $data['lng'],
            $data['accuracy'],
            $sesion->perimetro_id
        );

        $dentro = $validacion['dentro'];

        RegistroUbicacion::create([
            'sesion_id'           => $sesion->id,
            'tipo'                => 'heartbeat',

            'latitud'             => $data['lat'],
            'longitud'            => $data['lng'],

            'precision_metros'    => $data['accuracy'],

            'dentro_perimetro'    => $dentro,
            'precision_aceptable' => $validacion['precision_ok'],

            'es_mock'             => $data['es_mock'] ?? false,
            'es_root'             => $data['es_root'] ?? false,
            'es_emulador'         => $data['es_emulador'] ?? false,

            'gps_activado'        => $data['gps_activado'] ?? true,
            'internet_activo'     => $data['internet_activo'] ?? true,

            'bateria_porcentaje'  => $data['bateria_porcentaje'] ?? null,

            'registrado_en'       => now(),
        ]);

        $intervalo = $sesion->intervalo_heartbeat_esperado;

        if ($dentro) {

            $sesion->increment('heartbeats_validos_dentro_perimetro');

            $sesion->increment(
                'tiempo_valido_segundos',
                $intervalo
            );

        } else {

            $sesion->increment('heartbeats_invalidos_fuera_perimetro');

            $sesion->increment(
                'tiempo_fuera_perimetro_segundos',
                $intervalo
            );
        }

        $sesion->increment('heartbeats_recibidos');

        $sesion->refresh();

        return response()->json([
            'ok'                   => true,
            'dentro'               => $dentro,
            'porcentaje'           => $sesion->getPorcentajeCumplimiento(),
            'tiempo_valido_min'    => $sesion->tiempoValidoMinutos(),
        ]);
    }

    /**
     * Salida
     */
    public function salida(Request $request)
    {
        $data = $request->validate([
            'lat'      => 'required|numeric',
            'lng'      => 'required|numeric',
            'accuracy' => 'required|numeric',
        ]);

        $sesion = SesionAsistencia::where('user_id', $request->user()->id)
            ->where('estado', 'activa')
            ->firstOrFail();

        $sesion->update([
            'latitud_salida'   => $data['lat'],
            'longitud_salida'  => $data['lng'],
            'precision_salida' => $data['accuracy'],
            'hora_salida_real' => now(),
            'estado'           => 'completada',
        ]);

        RegistroUbicacion::create([
            'sesion_id'        => $sesion->id,
            'tipo'             => 'salida',

            'latitud'          => $data['lat'],
            'longitud'         => $data['lng'],

            'precision_metros' => $data['accuracy'],

            'registrado_en'    => now(),
        ]);

        $sesion->refresh();

        $resultado = $sesion->cumpleUmbral()
            ? 'aprobada'
            : 'rechazada_falta';

        $sesion->update([
            'resultado_asistencia' => $resultado,
            'observaciones' => 'Evaluación automática finalizada',
        ]);

        return response()->json([
            'message'     => 'Salida registrada',
            'resultado'   => $resultado,
            'porcentaje'  => $sesion->getPorcentajeCumplimiento(),
        ]);
    }

    /**
     * Estado actual
     */
    public function estado(Request $request)
    {
        $sesion = SesionAsistencia::where('user_id', $request->user()->id)
            ->where('estado', 'activa')
            ->with('clase')
            ->first();

        if (!$sesion) {
            return response()->json([
                'activo' => false
            ]);
        }

        return response()->json([
            'activo'               => true,
            'sesion_id'            => $sesion->id,
            'clase'                => $sesion->clase?->nombre,
            'porcentaje'           => $sesion->getPorcentajeCumplimiento(),
            'tiempo_valido_min'    => $sesion->tiempoValidoMinutos(),
            'hora_fin'             => $sesion->hora_fin_programada?->format('H:i'),
        ]);
    }
}
