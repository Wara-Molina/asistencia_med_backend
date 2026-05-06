<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registros_ubicacion', function (Blueprint $table) {

            // Seguridad Android
            $table->boolean('es_root')->default(false)
                  ->after('es_mock');

            $table->boolean('es_emulador')->default(false)
                  ->after('es_root');

            // Estado GPS
            $table->boolean('gps_activado')->default(true)
                  ->after('es_emulador');

            // Internet
            $table->boolean('internet_activo')->default(true)
                  ->after('gps_activado');

            // Nivel batería
            $table->integer('bateria_porcentaje')->nullable()
                  ->after('internet_activo');
        });
    }

    public function down(): void
    {
        Schema::table('registros_ubicacion', function (Blueprint $table) {

            $table->dropColumn([
                'es_root',
                'es_emulador',
                'gps_activado',
                'internet_activo',
                'bateria_porcentaje'
            ]);
        });
    }
};
