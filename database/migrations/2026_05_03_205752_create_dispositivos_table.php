<?php
// database/migrations/2026_05_03_100000_create_dispositivos_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispositivos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('device_id')->unique(); // UUID generado por la app

            // Metadata del dispositivo (se actualiza en cada login)
            $table->string('modelo')->nullable();
            $table->string('version_android')->nullable();
            $table->string('version_app')->nullable();
            $table->string('fabricante')->nullable();

            $table->timestamp('ultima_sincronizacion_info')->nullable();
            $table->timestamp('vinculado_en')->useCurrent();
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->unique(['user_id']); // 1 dispositivo por usuario
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispositivos');
    }
};
