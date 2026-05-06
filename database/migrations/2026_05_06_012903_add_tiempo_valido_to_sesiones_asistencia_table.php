<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sesiones_asistencia', function (Blueprint $table) {

            // Tiempo válido acumulado
            $table->integer('tiempo_valido_segundos')
                  ->default(0)
                  ->after('heartbeats_invalidos_fuera_perimetro');

            // Tiempo fuera del perímetro
            $table->integer('tiempo_fuera_perimetro_segundos')
                  ->default(0)
                  ->after('tiempo_valido_segundos');
        });
    }

    public function down(): void
    {
        Schema::table('sesiones_asistencia', function (Blueprint $table) {

            $table->dropColumn([
                'tiempo_valido_segundos',
                'tiempo_fuera_perimetro_segundos'
            ]);
        });
    }
};
