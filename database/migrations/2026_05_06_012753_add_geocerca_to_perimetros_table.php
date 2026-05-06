<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Agregar columna geometry POLYGON
        DB::statement("
            ALTER TABLE perimetros
            ADD COLUMN geocerca geometry(POLYGON, 4326)
        ");

        // Índice espacial GIST
        DB::statement("
            CREATE INDEX perimetros_geocerca_gist
            ON perimetros
            USING GIST (geocerca)
        ");
    }

    public function down(): void
    {
        DB::statement("
            DROP INDEX IF EXISTS perimetros_geocerca_gist
        ");

        DB::statement("
            ALTER TABLE perimetros
            DROP COLUMN IF EXISTS geocerca
        ");
    }
};
