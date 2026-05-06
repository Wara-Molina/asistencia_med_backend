<?php
// database/migrations/2026_05_03_100001_create_perimetros_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perimetros', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->decimal('latitud_centro', 10, 8);
            $table->decimal('longitud_centro', 10, 8);
            $table->integer('radio_metros');
            $table->decimal('altitud_centro', 8, 2)->nullable();
            $table->boolean('usar_3d')->default(false);
            $table->boolean('activo')->default(true);
            $table->text('descripcion')->nullable();
            $table->string('institucion')->nullable();
            $table->timestamps();
        });

        // Índice geoespacial GIST para consultas por coordenadas
        DB::statement("
            CREATE INDEX idx_perimetros_geografia
            ON perimetros
            USING GIST (
                CAST(ST_SetSRID(ST_MakePoint(longitud_centro, latitud_centro), 4326) AS geography)
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('perimetros');
    }
};
