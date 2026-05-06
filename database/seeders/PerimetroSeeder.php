<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PerimetroSeeder extends Seeder
{
    public function run(): void
    {
        // ⚠️ Coordenadas de ejemplo — cámbialas por las reales de tu institución
        $perimetros = [
            [
                'nombre'          => 'regimiento 5',
                'latitud_centro'  => -16.479601,
                'longitud_centro' => -68.193243,
                'radio_metros'    => 500,
                'altitud_centro'  => 3640.00,
                'usar_3d'         => false,
                'activo'          => true,
                'descripcion'     => 'Aula principal del tercer piso, edificio A',
                'institucion'     => 'Facultad de Medicina',
            ],
            [
                'nombre'          => 'upea',
                'latitud_centro'  => -16.493130,
                'longitud_centro' => -68.193816,
                'radio_metros'    => 500,
                'altitud_centro'  => 3638.00,
                'usar_3d'         => false,
                'activo'          => true,
                'descripcion'     => 'Laboratorio de anatomía y disección',
                'institucion'     => 'Facultad de Medicina',
            ],
            [
                'nombre'          => 'Auditorio Central',
                'latitud_centro'  => -16.4990,
                'longitud_centro' => -68.1490,
                'radio_metros'    => 80,
                'altitud_centro'  => 3639.00,
                'usar_3d'         => false,
                'activo'          => true,
                'descripcion'     => 'Auditorio para clases magistrales y conferencias',
                'institucion'     => 'Facultad de Medicina',
            ],
            [
                'nombre'          => 'Aula 205 — Bioquímica',
                'latitud_centro'  => -16.5020,
                'longitud_centro' => -68.1520,
                'radio_metros'    => 40,
                'altitud_centro'  => 3639.50,
                'usar_3d'         => false,
                'activo'          => true,
                'descripcion'     => 'Aula del segundo piso, edificio B',
                'institucion'     => 'Facultad de Medicina',
            ],
        ];

        foreach ($perimetros as $p) {
            DB::table('perimetros')->insert([
                ...$p,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
