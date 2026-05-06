<?php

namespace Database\Seeders;

use App\Models\Clase;
use App\Models\User;
use Illuminate\Database\Seeder;

class ClaseUsuarioSeeder extends Seeder
{
    public function run(): void
    {
        // IDs por rol (según el orden en que los creó UserSeeder)
        // admin = 1
        // docentes = 2, 3, 4
        // estudiantes = 5..14

        $docentes    = User::where('rol', 'docente')->pluck('id')->toArray();
        $estudiantes = User::where('rol', 'estudiante')->pluck('id')->toArray();
        $clases      = Clase::all();

        foreach ($clases as $clase) {
            // Inscribir 1 docente por clase
            $docenteId = $docentes[($clase->id - 1) % count($docentes)];
            $clase->usuarios()->syncWithoutDetaching([
                $docenteId => [
                    'rol'               => 'docente',
                    'estado_asistencia' => 'pendiente',
                ],
            ]);

            // Inscribir todos los estudiantes a todas las clases
            foreach ($estudiantes as $estudianteId) {
                $clase->usuarios()->syncWithoutDetaching([
                    $estudianteId => [
                        'rol'               => 'estudiante',
                        'estado_asistencia' => $this->estadoSimulado($clase->fecha),
                    ],
                ]);
            }
        }
    }

    /**
     * Para clases pasadas simula estado real,
     * para clases futuras o de hoy deja pendiente
     */
    private function estadoSimulado(string $fecha): string
    {
        $esPasada = now()->toDateString() > $fecha;
        if (!$esPasada) return 'pendiente';

        // Distribución realista: 75% presentes, 15% ausentes, 10% justificados
        $rand = rand(1, 100);
        if ($rand <= 75) return 'presente';
        if ($rand <= 90) return 'ausente';
        return 'justificado';
    }
}
