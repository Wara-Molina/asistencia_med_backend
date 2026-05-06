<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AsistenciaController;
use App\Http\Controllers\Api\ClaseController;
use App\Http\Controllers\Api\ReporteController;
use App\Http\Controllers\Api\DispositivoController;
use App\Http\Controllers\Api\SincronizacionOfflineController;

use App\Http\Controllers\Api\Admin\UsuarioController as AdminUsuarioController;
use App\Http\Controllers\Api\Admin\ClaseController as AdminClaseController;
use App\Http\Controllers\Api\Admin\PerimetroController as AdminPerimetroController;
use App\Http\Controllers\Api\Admin\AsistenciaController as AdminAsistenciaController;
use App\Http\Controllers\Api\Admin\DispositivoController as AdminDispositivoController;

Route::prefix('v1')->group(function () {

    // ─────────────────────────────────────────────
    // HEALTH CHECK
    // ─────────────────────────────────────────────
    Route::get('/health', function () {
        return response()->json([
            'ok' => true,
            'server_time' => now(),
            'environment' => app()->environment(),
        ]);
    });

    // ─────────────────────────────────────────────
    // LOGIN
    // ─────────────────────────────────────────────
    Route::middleware('throttle:5,1')->group(function () {

        Route::post('/login', [
            AuthController::class,
            'login'
        ]);
    });

    // ─────────────────────────────────────────────
    // MOBILE APP
    // ─────────────────────────────────────────────
    Route::middleware([
        'auth:sanctum',
        'device.check'
    ])->group(function () {

        // Auth
        Route::post('/logout', [
            AuthController::class,
            'logout'
        ]);

        // Dispositivo
        Route::get('/dispositivo', [
            DispositivoController::class,
            'show'
        ]);

        // Clases
        Route::prefix('clases')->group(function () {

            Route::get('/', [
                ClaseController::class,
                'index'
            ]);

            Route::get('/hoy', [
                ClaseController::class,
                'hoy'
            ]);

            Route::get('/{id}', [
                ClaseController::class,
                'show'
            ]);
        });

        // Asistencia
        Route::prefix('asistencia')->group(function () {

            Route::get('/estado', [
                AsistenciaController::class,
                'estado'
            ]);

            Route::post('/entrada', [
                AsistenciaController::class,
                'entrada'
            ]);

            Route::post('/heartbeat', [
                AsistenciaController::class,
                'heartbeat'
            ]);

            Route::post('/salida', [
                AsistenciaController::class,
                'salida'
            ]);
        });

        // Reportes
        Route::prefix('reportes')->group(function () {

            Route::get('/historial', [
                ReporteController::class,
                'historial'
            ]);

            Route::get('/resumen', [
                ReporteController::class,
                'resumen'
            ]);

            Route::get('/sesion/{id}', [
                ReporteController::class,
                'detalleSesion'
            ]);
        });

        // Offline
        Route::prefix('offline')->group(function () {

            Route::get('/sesiones', [
                SincronizacionOfflineController::class,
                'sesionesParaSincronizar'
            ]);

            Route::post('/sincronizar', [
                SincronizacionOfflineController::class,
                'sincronizar'
            ]);
        });
    });

    // ─────────────────────────────────────────────
    // ADMIN
    // ─────────────────────────────────────────────
    Route::middleware([
        'auth:sanctum',
        'device.check',
        'role:admin'
    ])
    ->prefix('admin')
    ->group(function () {

        // Usuarios
        Route::prefix('usuarios')->group(function () {

            Route::get('/', [
                AdminUsuarioController::class,
                'index'
            ]);

            Route::post('/', [
                AdminUsuarioController::class,
                'store'
            ]);

            Route::get('/{id}', [
                AdminUsuarioController::class,
                'show'
            ]);

            Route::put('/{id}', [
                AdminUsuarioController::class,
                'update'
            ]);

            Route::patch('/{id}/password', [
                AdminUsuarioController::class,
                'resetPassword'
            ]);

            Route::delete('/{id}', [
                AdminUsuarioController::class,
                'destroy'
            ]);
        });

        // Clases
        Route::prefix('clases')->group(function () {

            Route::get('/', [
                AdminClaseController::class,
                'index'
            ]);

            Route::post('/', [
                AdminClaseController::class,
                'store'
            ]);

            Route::get('/{id}', [
                AdminClaseController::class,
                'show'
            ]);

            Route::put('/{id}', [
                AdminClaseController::class,
                'update'
            ]);

            Route::post('/{id}/inscribir', [
                AdminClaseController::class,
                'inscribirUsuarios'
            ]);

            Route::delete('/{claseId}/usuarios/{userId}', [
                AdminClaseController::class,
                'removerUsuario'
            ]);
        });

        // Perímetros
        Route::prefix('perimetros')->group(function () {

            Route::get('/', [
                AdminPerimetroController::class,
                'index'
            ]);

            Route::get('/{id}', [
                AdminPerimetroController::class,
                'show'
            ]);

            Route::post('/', [
                AdminPerimetroController::class,
                'store'
            ]);

            Route::put('/{id}', [
                AdminPerimetroController::class,
                'update'
            ]);

            Route::delete('/{id}', [
                AdminPerimetroController::class,
                'destroy'
            ]);

            Route::post('/importar-geojson', [
                AdminPerimetroController::class,
                'importarGeoJson'
            ]);
        });

        // Asistencia
        Route::prefix('asistencia')->group(function () {

            Route::get('/clase/{claseId}', [
                AdminAsistenciaController::class,
                'reporteClase'
            ]);

            Route::patch(
                '/clase/{claseId}/usuario/{userId}/justificar',
                [
                    AdminAsistenciaController::class,
                    'justificar'
                ]
            );

            Route::post('/cerrar-huerfanas', [
                AdminAsistenciaController::class,
                'cerrarSesionesHuerfanas'
            ]);
        });

        // Dispositivos
        Route::prefix('dispositivos')->group(function () {

            Route::get('/', [
                AdminDispositivoController::class,
                'index'
            ]);

            Route::delete('/usuario/{userId}', [
                AdminDispositivoController::class,
                'desvincular'
            ]);

            Route::get('/usuario/{userId}/historial', [
                AdminDispositivoController::class,
                'historialDesvinculaciones'
            ]);
        });
    });
});
