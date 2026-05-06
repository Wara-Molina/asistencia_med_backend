<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Dispositivo;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Login + vinculación única de dispositivo
     */
    public function login(Request $request)
    {
        Log::info('Login attempt', [
            'email'     => $request->email,
            'device_id' => $request->device_id,
        ]);

        $request->validate([
            'email'            => 'required|email',
            'password'         => 'required',

            'device_id'        => 'required|string|max:255',

            'modelo'           => 'nullable|string|max:100',
            'fabricante'       => 'nullable|string|max:100',
            'version_android'  => 'nullable|string|max:50',
            'version_app'      => 'nullable|string|max:50',

            'firebase_token'   => 'nullable|string',

            'es_root'          => 'nullable|boolean',
            'es_emulador'      => 'nullable|boolean',
        ]);

        // ─────────────────────────────────────────────
        // Seguridad básica
        // ─────────────────────────────────────────────

        if ($request->boolean('es_emulador')) {
            return response()->json([
                'error' => 'Emuladores no permitidos'
            ], 403);
        }

        // Opcional:
        // bloquear root si deseas máxima seguridad

        /*
        if ($request->boolean('es_root')) {
            return response()->json([
                'error' => 'Dispositivo root no permitido'
            ], 403);
        }
        */

        // ─────────────────────────────────────────────
        // Usuario
        // ─────────────────────────────────────────────

        $user = User::where('email', $request->email)->first();

        if (
            !$user ||
            !Hash::check($request->password, $user->password)
        ) {

            Log::warning('Credenciales inválidas', [
                'email' => $request->email,
            ]);

            throw ValidationException::withMessages([
                'email' => ['Credenciales inválidas']
            ]);
        }

        if (!$user->activo) {
            return response()->json([
                'error' => 'Cuenta desactivada'
            ], 403);
        }

        // ─────────────────────────────────────────────
        // Validar dispositivo único
        // ─────────────────────────────────────────────

        $deviceId = $request->device_id;

        $dispositivo = Dispositivo::where('user_id', $user->id)
            ->first();

        // Ya tiene otro dispositivo vinculado
        if (
            $dispositivo &&
            (
                $dispositivo->device_id !== $deviceId ||
                !$dispositivo->activo
            )
        ) {

            Log::warning('Intento desde dispositivo no autorizado', [
                'user_id'  => $user->id,
                'device_id'=> $deviceId,
            ]);

            return response()->json([
                'error' => 'Dispositivo no autorizado'
            ], 403);
        }

        // ─────────────────────────────────────────────
        // Primer login → vincular dispositivo
        // ─────────────────────────────────────────────

        if (!$dispositivo) {

            $dispositivo = Dispositivo::create([
                'user_id'                    => $user->id,

                'device_id'                  => $deviceId,

                'modelo'                     => $request->modelo,
                'fabricante'                 => $request->fabricante,

                'version_android'            => $request->version_android,
                'version_app'                => $request->version_app,

                'firebase_token'             => $request->firebase_token,

                'ultimo_login_ip'            => $request->ip(),
                'ultimo_login_at'            => now(),

                'ultima_sincronizacion_info' => now(),

                'vinculado_en'               => now(),

                'activo'                     => true,
            ]);

        } else {

            // Actualizar metadata del dispositivo
            $dispositivo->update([

                'modelo'                     => $request->modelo
                                                ?? $dispositivo->modelo,

                'fabricante'                 => $request->fabricante
                                                ?? $dispositivo->fabricante,

                'version_android'            => $request->version_android
                                                ?? $dispositivo->version_android,

                'version_app'                => $request->version_app
                                                ?? $dispositivo->version_app,

                'firebase_token'             => $request->firebase_token
                                                ?? $dispositivo->firebase_token,

                'ultimo_login_ip'            => $request->ip(),

                'ultimo_login_at'            => now(),

                'ultima_sincronizacion_info' => now(),
            ]);
        }

        // ─────────────────────────────────────────────
        // Token Sanctum
        // ─────────────────────────────────────────────

        $user->tokens()->delete();

        $token = $user->createToken(
            'attendance-app'
        )->plainTextToken;

        Log::info('Login exitoso', [
            'user_id' => $user->id,
        ]);

        return response()->json([

            'message' => 'Autenticación exitosa',

            'token'   => $token,

            'user'    => [
                'id'                     => $user->id,
                'name'                   => $user->name,
                'email'                  => $user->email,
                'rol'                    => $user->rol,
                'codigo_institucional'   => $user->codigo_institucional,
            ],

            'device_id'       => $deviceId,

            'es_primera_vez'  => $dispositivo->wasRecentlyCreated,
        ]);
    }

    /**
     * Logout
     */
    public function logout(Request $request)
    {
        $request->user()
            ->currentAccessToken()
            ->delete();

        return response()->json([
            'message' => 'Sesión cerrada'
        ]);
    }
}
