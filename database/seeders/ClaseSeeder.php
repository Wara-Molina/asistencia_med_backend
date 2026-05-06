<?php

namespace Database\Seeders;

use App\Models\Clase;
use Illuminate\Database\Seeder;

class ClaseSeeder extends Seeder
{
    public function run(): void
    {
        $hoy       = now()->toDateString();

        $manana    = now()->addDay()->toDateString();

        $ayer      = now()->subDay()->toDateString();

        $semPasada = now()->subDays(7)->toDateString();

        $inicioAhora =
            now()->subMinutes(5)->format('H:i:s');

        $finAhora =
            now()->addHour()->format('H:i:s');

        $clases = [

            // ─────────────────────────────────
            // CLASE ACTIVA AHORA
            // ─────────────────────────────────

            [
                'nombre'                       =>
                    'Clase Prueba Tiempo Real',

                'perimetro_id'                 => 1,

                'fecha'                        => $hoy,

                'hora_inicio'                  => $inicioAhora,

                'hora_fin'                     => $finAhora,

                'tolerancia_entrada_minutos'   => 10,

                'intervalo_heartbeat_segundos' => 60,

                'umbral_aprobacion_porcentaje' => 85,

                'requiere_biometria'           => true,

                'activo'                       => true,
            ],

            // ─────────────────────────────────
            // HOY
            // ─────────────────────────────────

            [
                'nombre'                       =>
                    'Medicina Interna I',

                'perimetro_id'                 => 1,

                'fecha'                        => $hoy,

                'hora_inicio'                  => '08:00:00',

                'hora_fin'                     => '09:00:00',

                'tolerancia_entrada_minutos'   => 10,

                'intervalo_heartbeat_segundos' => 60,

                'umbral_aprobacion_porcentaje' => 85,

                'requiere_biometria'           => true,

                'activo'                       => true,
            ],

            [
                'nombre'                       =>
                    'Anatomía Clínica II',

                'perimetro_id'                 => 2,

                'fecha'                        => $hoy,

                'hora_inicio'                  => '09:00:00',

                'hora_fin'                     => '10:00:00',

                'tolerancia_entrada_minutos'   => 10,

                'intervalo_heartbeat_segundos' => 60,

                'umbral_aprobacion_porcentaje' => 85,

                'requiere_biometria'           => true,

                'activo'                       => true,
            ],

            [
                'nombre'                       =>
                    'Farmacología General',

                'perimetro_id'                 => 4,

                'fecha'                        => $hoy,

                'hora_inicio'                  => '14:00:00',

                'hora_fin'                     => '15:00:00',

                'tolerancia_entrada_minutos'   => 10,

                'intervalo_heartbeat_segundos' => 60,

                'umbral_aprobacion_porcentaje' => 85,

                'requiere_biometria'           => true,

                'activo'                       => true,
            ],

            // ─────────────────────────────────
            // MAÑANA
            // ─────────────────────────────────

            [
                'nombre'                       =>
                    'Bioquímica Clínica',

                'perimetro_id'                 => 4,

                'fecha'                        => $manana,

                'hora_inicio'                  => '08:00:00',

                'hora_fin'                     => '09:00:00',

                'tolerancia_entrada_minutos'   => 10,

                'intervalo_heartbeat_segundos' => 60,

                'umbral_aprobacion_porcentaje' => 85,

                'requiere_biometria'           => true,

                'activo'                       => true,
            ],

            [
                'nombre'                       =>
                    'Urgencias Médicas',

                'perimetro_id'                 => 3,

                'fecha'                        => $manana,

                'hora_inicio'                  => '09:00:00',

                'hora_fin'                     => '10:00:00',

                'tolerancia_entrada_minutos'   => 10,

                'intervalo_heartbeat_segundos' => 60,

                'umbral_aprobacion_porcentaje' => 85,

                'requiere_biometria'           => false,

                'activo'                       => true,
            ],

            // ─────────────────────────────────
            // HISTORIAL
            // ─────────────────────────────────

            [
                'nombre'                       =>
                    'Histología',

                'perimetro_id'                 => 2,

                'fecha'                        => $ayer,

                'hora_inicio'                  => '08:00:00',

                'hora_fin'                     => '09:00:00',

                'tolerancia_entrada_minutos'   => 10,

                'intervalo_heartbeat_segundos' => 60,

                'umbral_aprobacion_porcentaje' => 85,

                'requiere_biometria'           => true,

                'activo'                       => true,
            ],

            [
                'nombre'                       =>
                    'Microbiología',

                'perimetro_id'                 => 4,

                'fecha'                        => $semPasada,

                'hora_inicio'                  => '10:00:00',

                'hora_fin'                     => '11:00:00',

                'tolerancia_entrada_minutos'   => 10,

                'intervalo_heartbeat_segundos' => 60,

                'umbral_aprobacion_porcentaje' => 85,

                'requiere_biometria'           => true,

                'activo'                       => true,
            ],
        ];

        foreach ($clases as $c) {

            Clase::create([

                ...$c,

                'created_at' => now(),

                'updated_at' => now(),
            ]);
        }
    }
}
