<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UsuarioController extends Controller
{
    /**
     * Listar usuarios
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([

            'rol'
                => 'nullable|in:admin,docente,estudiante',

            'buscar'
                => 'nullable|string|max:100',

            'activo'
                => 'nullable|boolean',
        ]);

        $query = User::query();

        if ($request->filled('rol')) {

            $query->where(
                'rol',
                $request->rol
            );
        }

        if ($request->filled('activo')) {

            $query->where(
                'activo',
                $request->boolean('activo')
            );
        }

        if ($request->filled('buscar')) {

            $buscar = $request->buscar;

            $query->where(function ($q) use ($buscar) {

                $q->where(
                    'name',
                    'ilike',
                    "%{$buscar}%"
                )
                ->orWhere(
                    'email',
                    'ilike',
                    "%{$buscar}%"
                )
                ->orWhere(
                    'codigo_institucional',
                    'ilike',
                    "%{$buscar}%"
                );
            });
        }

        return response()->json(

            $query
                ->with([
                    'dispositivo:user_id,modelo,activo,vinculado_en'
                ])
                ->orderBy('name')
                ->paginate(20)
        );
    }

    /**
     * Crear usuario
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([

            'name'
                => 'required|string|max:100',

            'email'
                => 'required|email|unique:users,email',

            'password'
                => 'required|string|min:8',

            'rol'
                => 'required|in:admin,docente,estudiante',

            'codigo_institucional'
                => 'nullable|string|max:50|unique:users,codigo_institucional',

            'telefono'
                => 'nullable|string|max:20',

            'activo'
                => 'nullable|boolean',
        ]);

        $user = User::create([

            'name'
                => $data['name'],

            'email'
                => $data['email'],

            'password'
                => Hash::make($data['password']),

            'rol'
                => $data['rol'],

            'codigo_institucional'
                => $data['codigo_institucional'] ?? null,

            'telefono'
                => $data['telefono'] ?? null,

            'activo'
                => $data['activo'] ?? true,
        ]);

        return response()->json([

            'message'
                => 'Usuario creado correctamente',

            'user'
                => $user,
        ], 201);
    }

    /**
     * Mostrar usuario
     */
    public function show(int $id): JsonResponse
    {
        $user = User::with([

                'dispositivo',

                'clases:id,nombre,fecha,hora_inicio,hora_fin',
            ])
            ->findOrFail($id);

        return response()->json([

            'id'
                => $user->id,

            'name'
                => $user->name,

            'email'
                => $user->email,

            'rol'
                => $user->rol,

            'codigo_institucional'
                => $user->codigo_institucional,

            'telefono'
                => $user->telefono,

            'activo'
                => $user->activo,

            'created_at'
                => $user->created_at
                    ?->format('Y-m-d H:i:s'),

            'dispositivo'
                => $user->dispositivo,

            'clases'
                => $user->clases,
        ]);
    }

    /**
     * Actualizar usuario
     */
    public function update(
        Request $request,
        int $id
    ): JsonResponse {

        $user = User::findOrFail($id);

        $data = $request->validate([

            'name'
                => 'sometimes|string|max:100',

            'email'
                => "sometimes|email|unique:users,email,{$id}",

            'rol'
                => 'sometimes|in:admin,docente,estudiante',

            'codigo_institucional'
                => "sometimes|nullable|string|max:50|unique:users,codigo_institucional,{$id}",

            'telefono'
                => 'sometimes|nullable|string|max:20',

            'activo'
                => 'sometimes|boolean',
        ]);

        $user->update($data);

        return response()->json([

            'message'
                => 'Usuario actualizado correctamente',

            'user'
                => $user->fresh(),
        ]);
    }

    /**
     * Resetear contraseña
     */
    public function resetPassword(
        Request $request,
        int $id
    ): JsonResponse {

        $data = $request->validate([

            'password'
                => 'required|string|min:8|confirmed',
        ]);

        $user = User::findOrFail($id);

        $user->update([

            'password'
                => Hash::make($data['password']),
        ]);

        // Revocar tokens
        $user->tokens()->delete();

        return response()->json([

            'message'
                => 'Contraseña actualizada correctamente',
        ]);
    }

    /**
     * Desactivar usuario
     */
    public function destroy(int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        $user->update([
            'activo' => false
        ]);

        // Revocar tokens
        $user->tokens()->delete();

        return response()->json([
            'message' => 'Usuario desactivado'
        ]);
    }
}
