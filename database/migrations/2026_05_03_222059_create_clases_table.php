<?php
// database/migrations/xxxx_create_clases_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clases', function (Blueprint $table) {
            $table->id();
            $table->string('nombre'); // Ej: "Medicina Interna - Aula 301"
            $table->foreignId('perimetro_id')->constrained('perimetros')->onDelete('restrict');
            $table->date('fecha'); // Fecha de la clase
            $table->time('hora_inicio'); // Hora programada de inicio
            $table->time('hora_fin'); // Hora programada de fin
            $table->integer('tolerancia_entrada_minutos')->default(10); // ±10 min
            $table->integer('intervalo_heartbeat_segundos')->default(60); // Cada 60s
            $table->integer('umbral_aprobacion_porcentaje')->default(90); // 90% de confirmaciones
            $table->boolean('requiere_biometria')->default(true);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            // Índice para buscar clases activas por fecha
            $table->index(['fecha', 'activo', 'perimetro_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clases');
    }
};
