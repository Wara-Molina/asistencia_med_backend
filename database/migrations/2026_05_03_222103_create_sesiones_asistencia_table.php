<?php
// database/migrations/2026_05_03_100004_create_sesiones_asistencia_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesiones_asistencia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('clase_id')->nullable()->constrained('clases')->onDelete('set null');
            $table->foreignId('perimetro_id')->constrained('perimetros')->onDelete('restrict');
            $table->string('device_id'); // Debe coincidir con dispositivos.device_id

            // Horarios programados vs reales
            $table->timestamp('hora_inicio_programada')->nullable();
            $table->timestamp('hora_fin_programada')->nullable();

            // ✅ NOTA: estos valores son snapshot — se copian desde `clases` al crear
            // la sesión para preservar los parámetros exactos con que fue evaluada,
            // aunque la clase se modifique después.
            $table->integer('tolerancia_entrada_minutos')->default(10);
            $table->integer('intervalo_heartbeat_esperado')->default(60);
            $table->integer('umbral_aprobacion_porcentaje')->default(90);

            // Ubicación de entrada
            $table->decimal('latitud_entrada', 10, 8)->nullable();
            $table->decimal('longitud_entrada', 10, 8)->nullable();
            $table->decimal('precision_entrada', 5, 2)->nullable();
            $table->timestamp('hora_entrada_real')->nullable();

            // Ubicación de salida
            $table->decimal('latitud_salida', 10, 8)->nullable();
            $table->decimal('longitud_salida', 10, 8)->nullable();
            $table->decimal('precision_salida', 5, 2)->nullable();
            $table->timestamp('hora_salida_real')->nullable();

            // Contadores de heartbeats
            $table->integer('total_heartbeats_esperados')->default(120);
            $table->integer('heartbeats_recibidos')->default(0);
            $table->integer('heartbeats_validos_dentro_perimetro')->default(0);
            $table->integer('heartbeats_invalidos_fuera_perimetro')->default(0);

            // Estado y resultado
            $table->enum('estado', ['pendiente', 'activa', 'completada', 'cancelada'])
                  ->default('pendiente');
            $table->enum('resultado_asistencia', [
                'pendiente',
                'aprobada',
                'rechazada_falta',
                'rechazada_ubicacion',
                'rechazada_dispositivo'
            ])->default('pendiente');

            $table->text('observaciones')->nullable();
            $table->json('metadata')->nullable(); // batería, red, etc.
            $table->timestamps();

            $table->index(['user_id', 'estado', 'hora_inicio_programada']);
            $table->index(['device_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesiones_asistencia');
    }
};
