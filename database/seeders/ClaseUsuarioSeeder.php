<?php

namespace Database\Seeders;

use App\Models\Clase;
use App\Models\User;
use Illuminate\Database\Seeder;

class ClaseUsuarioSeeder extends Seeder
{
    public function run(): void
    {
        // ─────────────────────────────────────
        // SOLO DOCENTES
        // ─────────────────────────────────────

        $docentes = User::where(
            'rol',
            'docente'
        )->pluck('id')->toArray();

        $clases = Clase::all();

        foreach ($clases as $clase) {

            // Asignar docente automáticamente

            $docenteId =
                $docentes[
                    ($clase->id - 1)
                    % count($docentes)
                ];

            $clase
                ->usuarios()
                ->syncWithoutDetaching([

                    $docenteId => [

                        'rol' =>
                            'docente',

                        'estado_asistencia' =>
                            $this->estadoSimulado(
                                $clase->fecha
                            ),
                    ],
                ]);
        }
    }

    // ─────────────────────────────────────────
    // ESTADO SIMULADO
    // ─────────────────────────────────────────

    private function estadoSimulado(
        string $fecha
    ): string {

        // Clases futuras o de hoy

        if (
            now()->toDateString()
            <= $fecha
        ) {

            return 'pendiente';
        }

        // Distribución realista

        $rand = rand(1, 100);

        if ($rand <= 85) {

            return 'presente';
        }

        if ($rand <= 95) {

            return 'ausente';
        }

        return 'justificado';
    }
}
