<?php
// database/migrations/2026_05_03_100006_create_logs_desvinculacion_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logs_desvinculacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('admin_id')->constrained('users')->onDelete('restrict');
            $table->string('device_id_anterior');
            $table->string('device_id_nuevo')->nullable();
            $table->string('motivo');
            $table->text('observaciones')->nullable();
            $table->ipAddress('ip_solicitud')->nullable();
            $table->timestamp('ejecutado_en')->useCurrent();
            $table->timestamps();

            $table->index(['user_id', 'ejecutado_en']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logs_desvinculacion');
    }
};
