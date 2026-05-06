<?php
// database/migrations/2026_05_03_100007_create_sincronizaciones_offline_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sincronizaciones_offline', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesion_id')->constrained('sesiones_asistencia')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('device_id');

            // Registros guardados localmente en el dispositivo
            // Cada item: { lat, lng, accuracy, registrado_en, tipo }
            $table->json('registros');

            $table->integer('total_registros');        // Cuántos vienen en el lote
            $table->integer('registros_procesados')->default(0);
            $table->integer('registros_rechazados')->default(0);

            $table->enum('estado', ['pendiente', 'procesado', 'procesado_parcial', 'rechazado'])
                  ->default('pendiente');

            $table->text('error')->nullable();                     // Si falló el lote completo
            $table->timestamp('recibido_en')->useCurrent();
            $table->timestamp('procesado_en')->nullable();
            $table->timestamps();

            $table->index(['sesion_id', 'estado']);
            $table->index(['user_id', 'recibido_en']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sincronizaciones_offline');
    }
};
