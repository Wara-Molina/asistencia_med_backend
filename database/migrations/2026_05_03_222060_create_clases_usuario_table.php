<?php
// database/migrations/2026_05_03_100003_create_clase_usuario_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clase_usuario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clase_id')->constrained('clases')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');

            // Rol dentro de la clase
            $table->enum('rol', ['estudiante', 'docente'])->default('estudiante');

            // ✅ Estado de asistencia calculado al cerrar la sesión
            $table->enum('estado_asistencia', [
                'pendiente',    // Aún no se procesó
                'presente',     // Aprobó el umbral de heartbeats
                'ausente',      // No registró entrada
                'parcial',      // Entró pero no completó el umbral
                'justificado'   // Ausencia justificada manualmente por admin
            ])->default('pendiente');

            $table->text('justificacion')->nullable(); // Si fue justificado, razón
            $table->foreignId('justificado_por')->nullable()
                  ->constrained('users')->onDelete('set null'); // Admin que justificó

            $table->timestamps();

            // Un usuario aparece una sola vez por clase
            $table->unique(['clase_id', 'user_id']);

            // Índices útiles para reportes
            $table->index(['user_id', 'estado_asistencia']);
            $table->index(['clase_id', 'estado_asistencia']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clase_usuario');
    }
};
