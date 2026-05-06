<?php

namespace Database\Seeders;

use App\Models\Clase;
use Illuminate\Database\Seeder;

class ClaseSeeder extends Seeder
{
    public function run(): void
    {
        $hoy      = now()->toDateString();
        $manana   = now()->addDay()->toDateString();
        $ayer     = now()->subDay()->toDateString();
        $semPasada = now()->subDays(7)->toDateString();

        $clases = [
            // ── Clases de HOY (para testear la app en tiempo real) ──
            [
                'nombre'                       => 'Medicina Interna I',
                'perimetro_id'                 => 1,
                'fecha'                        => $hoy,
                'hora_inicio'                  => '08:45:00',
                'hora_fin'                     => '09:00:00',
                'tolerancia_entrada_minutos'   => 10,
                'intervalo_heartbeat_segundos' => 60,
                'umbral_aprobacion_porcentaje' => 90,
                'requiere_biometria'           => true,
                'activo'                       => true,
            ],
            [
                'nombre'                       => 'Anatomía Clínica II',
                'perimetro_id'                 => 2,
                'fecha'                        => $hoy,
                'hora_inicio'                  => '02:35:00',
                'hora_fin'                     => '03:00:00',
                'tolerancia_entrada_minutos'   => 10,
                'intervalo_heartbeat_segundos' => 60,
                'umbral_aprobacion_porcentaje' => 90,
                'requiere_biometria'           => true,
                'activo'                       => true,
            ],
            [
                'nombre'                       => 'Farmacología General',
                'perimetro_id'                 => 4,
                'fecha'                        => $hoy,
                'hora_inicio'                  => '14:00:00',
                'hora_fin'                     => '16:00:00',
                'tolerancia_entrada_minutos'   => 10,
                'intervalo_heartbeat_segundos' => 60,
                'umbral_aprobacion_porcentaje' => 85,
                'requiere_biometria'           => true,
                'activo'                       => true,
            ],

            // ── Clases de MAÑANA ────────────────────────────────────
            [
                'nombre'                       => 'Bioquímica Clínica',
                'perimetro_id'                 => 4,
                'fecha'                        => $manana,
                'hora_inicio'                  => '08:00:00',
                'hora_fin'                     => '10:00:00',
                'tolerancia_entrada_minutos'   => 10,
                'intervalo_heartbeat_segundos' => 60,
                'umbral_aprobacion_porcentaje' => 90,
                'requiere_biometria'           => true,
                'activo'                       => true,
            ],
            [
                'nombre'                       => 'Conferencia: Urgencias Médicas',
                'perimetro_id'                 => 3,
                'fecha'                        => $manana,
                'hora_inicio'                  => '15:00:00',
                'hora_fin'                     => '17:00:00',
                'tolerancia_entrada_minutos'   => 15,
                'intervalo_heartbeat_segundos' => 60,
                'umbral_aprobacion_porcentaje' => 80,
                'requiere_biometria'           => false,
                'activo'                       => true,
            ],

            // ── Clases PASADAS (para historial) ─────────────────────
            [
                'nombre'                       => 'Medicina Interna I',
                'perimetro_id'                 => 1,
                'fecha'                        => $ayer,
                'hora_inicio'                  => '08:00:00',
                'hora_fin'                     => '10:00:00',
                'tolerancia_entrada_minutos'   => 10,
                'intervalo_heartbeat_segundos' => 60,
                'umbral_aprobacion_porcentaje' => 90,
                'requiere_biometria'           => true,
                'activo'                       => true,
            ],
            [
                'nombre'                       => 'Anatomía Clínica II',
                'perimetro_id'                 => 2,
                'fecha'                        => $ayer,
                'hora_inicio'                  => '10:30:00',
                'hora_fin'                     => '12:30:00',
                'tolerancia_entrada_minutos'   => 10,
                'intervalo_heartbeat_segundos' => 60,
                'umbral_aprobacion_porcentaje' => 90,
                'requiere_biometria'           => true,
                'activo'                       => true,
            ],
            [
                'nombre'                       => 'Farmacología General',
                'perimetro_id'                 => 4,
                'fecha'                        => $semPasada,
                'hora_inicio'                  => '09:00:00',
                'hora_fin'                     => '10:00:00',
                'tolerancia_entrada_minutos'   => 10,
                'intervalo_heartbeat_segundos' => 60,
                'umbral_aprobacion_porcentaje' => 85,
                'requiere_biometria'           => true,
                'activo'                       => true,
            ],
            [
                'nombre'                       => 'Bioquímica Clínica',
                'perimetro_id'                 => 4,
                'fecha'                        => $semPasada,
                'hora_inicio'                  => '08:00:00',
                'hora_fin'                     => '10:00:00',
                'tolerancia_entrada_minutos'   => 10,
                'intervalo_heartbeat_segundos' => 60,
                'umbral_aprobacion_porcentaje' => 90,
                'requiere_biometria'           => true,
                'activo'                       => true,
            ],
        ];

        foreach ($clases as $c) {
            Clase::create([...$c, 'created_at' => now(), 'updated_at' => now()]);
        }
    }
}
