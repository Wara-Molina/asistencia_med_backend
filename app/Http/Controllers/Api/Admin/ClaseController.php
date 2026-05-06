<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Clase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClaseController extends Controller
{
    /**
     * Listado de clases
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([

            'fecha'
                => 'nullable|date',

            'perimetro_id'
                => 'nullable|exists:perimetros,id',
        ]);

        $query = Clase::with([
            'perimetro:id,nombre'
        ]);

        if ($request->filled('fecha')) {

            $query->paraFecha(
                $request->fecha
            );
        }

        if ($request->filled('perimetro_id')) {

            $query->where(
                'perimetro_id',
                $request->perimetro_id
            );
        }

        return response()->json(
            $query
                ->orderByDesc('fecha')
                ->orderBy('hora_inicio')
                ->paginate(20)
        );
    }

    /**
     * Crear clase
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([

            'nombre'
                => 'required|string|max:150',

            'perimetro_id'
                => 'required|exists:perimetros,id',

            'fecha'
                => 'required|date|after_or_equal:today',

            'hora_inicio'
                => 'required|date_format:H:i',

            'hora_fin'
                => 'required|date_format:H:i|after:hora_inicio',

            'tolerancia_entrada_minutos'
                => 'nullable|integer|min:0|max:60',

            'intervalo_heartbeat_segundos'
                => 'nullable|integer|min:30|max:300',

            'umbral_aprobacion_porcentaje'
                => 'nullable|integer|min:50|max:100',

            'requiere_biometria'
                => 'nullable|boolean',

            'activo'
                => 'nullable|boolean',
        ]);

        $clase = Clase::create([

            'nombre'
                => $data['nombre'],

            'perimetro_id'
                => $data['perimetro_id'],

            'fecha'
                => $data['fecha'],

            'hora_inicio'
                => $data['hora_inicio'],

            'hora_fin'
                => $data['hora_fin'],

            'tolerancia_entrada_minutos'
                => $data['tolerancia_entrada_minutos'] ?? 10,

            'intervalo_heartbeat_segundos'
                => $data['intervalo_heartbeat_segundos'] ?? 60,

            'umbral_aprobacion_porcentaje'
                => $data['umbral_aprobacion_porcentaje'] ?? 80,

            'requiere_biometria'
                => $data['requiere_biometria'] ?? true,

            'activo'
                => $data['activo'] ?? true,
        ]);

        return response()->json([

            'message'
                => 'Clase creada correctamente',

            'clase'
                => $clase,
        ], 201);
    }

    /**
     * Mostrar detalle de clase
     */
    public function show(int $id): JsonResponse
    {
        $clase = Clase::with([

                'perimetro:id,nombre',

                'usuarios:id,name,email,codigo_institucional',
            ])
            ->findOrFail($id);

        $estadisticas = $clase->usuarios()
            ->selectRaw("
                COUNT(*) as total,

                SUM(
                    CASE
                        WHEN estado_asistencia = 'presente'
                        THEN 1
                        ELSE 0
                    END
                ) as presentes,

                SUM(
                    CASE
                        WHEN estado_asistencia = 'ausente'
                        THEN 1
                        ELSE 0
                    END
                ) as ausentes,

                SUM(
                    CASE
                        WHEN estado_asistencia = 'justificado'
                        THEN 1
                        ELSE 0
                    END
                ) as justificados,

                SUM(
                    CASE
                        WHEN estado_asistencia = 'pendiente'
                        THEN 1
                        ELSE 0
                    END
                ) as pendientes
            ")
            ->first();

        return response()->json([

            'clase'
                => $clase,

            'estadisticas'
                => $estadisticas,
        ]);
    }

    /**
     * Actualizar clase
     */
    public function update(
        Request $request,
        int $id
    ): JsonResponse {

        $clase = Clase::findOrFail($id);

        $data = $request->validate([

            'nombre'
                => 'sometimes|string|max:150',

            'perimetro_id'
                => 'sometimes|exists:perimetros,id',

            'fecha'
                => 'sometimes|date',

            'hora_inicio'
                => 'sometimes|date_format:H:i',

            'hora_fin'
                => 'sometimes|date_format:H:i|after:hora_inicio',

            'tolerancia_entrada_minutos'
                => 'sometimes|integer|min:0|max:60',

            'intervalo_heartbeat_segundos'
                => 'sometimes|integer|min:30|max:300',

            'umbral_aprobacion_porcentaje'
                => 'sometimes|integer|min:50|max:100',

            'requiere_biometria'
                => 'sometimes|boolean',

            'activo'
                => 'sometimes|boolean',
        ]);

        $clase->update($data);

        return response()->json([

            'message'
                => 'Clase actualizada',

            'clase'
                => $clase->fresh(),
        ]);
    }

    /**
     * Inscribir usuarios
     */
    public function inscribirUsuarios(
        Request $request,
        int $id
    ): JsonResponse {

        $clase = Clase::findOrFail($id);

        $data = $request->validate([

            'usuarios'
                => 'required|array|min:1',

            'usuarios.*.id'
                => 'required|exists:users,id',

            'usuarios.*.rol'
                => 'required|in:docente,estudiante',
        ]);

        $syncData = collect(
            $data['usuarios']
        )->mapWithKeys(function ($u) {

            return [

                $u['id'] => [

                    'rol'
                        => $u['rol'],

                    'estado_asistencia'
                        => 'pendiente',
                ]
            ];
        })->toArray();

        $clase->usuarios()
            ->syncWithoutDetaching($syncData);

        return response()->json([

            'message'
                => 'Usuarios inscritos correctamente',

            'inscritos'
                => count($syncData),
        ]);
    }

    /**
     * Remover usuario
     */
    public function removerUsuario(
        int $claseId,
        int $userId
    ): JsonResponse {

        $clase = Clase::findOrFail($claseId);

        $clase->usuarios()
            ->detach($userId);

        return response()->json([
            'message' => 'Usuario removido'
        ]);
    }
}
