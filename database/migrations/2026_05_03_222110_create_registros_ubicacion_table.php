<?php
// database/migrations/2026_05_03_100005_create_registros_ubicacion_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registros_ubicacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesion_id')->constrained('sesiones_asistencia')->onDelete('cascade');

            // ✅ NUEVO: tipo de registro para diferenciar sin depender del orden temporal
            $table->enum('tipo', ['entrada', 'heartbeat', 'salida'])->default('heartbeat');

            // Coordenadas
            $table->decimal('latitud', 10, 8);
            $table->decimal('longitud', 10, 8);
            $table->decimal('altitud', 8, 2)->nullable();
            $table->decimal('precision_metros', 5, 2);

            // Validaciones
            $table->boolean('dentro_perimetro')->default(true);
            $table->boolean('precision_aceptable')->default(true);
            $table->boolean('es_mock')->default(false); // Detecta GPS falso

            // Timestamps
            $table->timestamp('registrado_en');
            $table->timestamp('procesado_en')->useCurrent();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['sesion_id', 'registrado_en']);
            $table->index(['dentro_perimetro', 'precision_aceptable']);
            // ✅ Índice útil para filtrar por tipo
            $table->index(['sesion_id', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registros_ubicacion');
    }
};
