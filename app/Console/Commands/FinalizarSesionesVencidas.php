<?php

namespace App\Console\Commands;

use App\Models\SesionAsistencia;
use Illuminate\Console\Command;

class FinalizarSesionesVencidas extends Command
{
    /**
     * Nombre del comando
     */
    protected $signature = 'asistencia:finalizar-vencidas';

    /**
     * Descripción
     */
    protected $description =
        'Finaliza sesiones activas vencidas';

    /**
     * Ejecutar command
     */
    public function handle(): void
    {
        $sesiones = SesionAsistencia::where(
                'estado',
                'activa'
            )
            ->where(
                'hora_fin_programada',
                '<',
                now()
            )
            ->get();

        foreach ($sesiones as $sesion) {

            $resultado =
                $sesion->cumpleUmbral()
                    ? 'aprobada'
                    : 'rechazada_falta';

            $sesion->update([

                'estado'
                    => 'completada',

                'hora_salida_real'
                    => now(),

                'resultado_asistencia'
                    => $resultado,

                'observaciones'
                    => 'Finalización automática',
            ]);

            $this->info(
                "Sesión {$sesion->id} finalizada"
            );
        }

        $this->info('Proceso completado');
    }
}
