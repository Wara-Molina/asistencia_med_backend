<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Punto geográfico real
        DB::statement("
            ALTER TABLE registros_ubicacion
            ADD COLUMN ubicacion geometry(POINT, 4326)
        ");

        // Índice espacial
        DB::statement("
            CREATE INDEX registros_ubicacion_gist
            ON registros_ubicacion
            USING GIST (ubicacion)
        ");
    }

    public function down(): void
    {
        DB::statement("
            DROP INDEX IF EXISTS registros_ubicacion_gist
        ");

        DB::statement("
            ALTER TABLE registros_ubicacion
            DROP COLUMN IF EXISTS ubicacion
        ");
    }
};
