<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PerimetroSeeder extends Seeder
{
    public function run(): void
    {
        $perimetros = [

            [
                'nombre'          => 'UPEA Medicina',

                'latitud_centro'  => -16.496017,

                'longitud_centro' => -68.194124,

                'radio_metros'    => 80,

                'altitud_centro'  => 4048.00,

                'usar_3d'         => false,

                'activo'          => true,

                'descripcion'     =>
                    'Campus Medicina UPEA El Alto',

                'institucion'     =>
                    'Universidad Pública de El Alto',
            ],

            [
                'nombre'          => 'Bloque Anatomía',

                'latitud_centro'  => -16.495720,

                'longitud_centro' => -68.193760,

                'radio_metros'    => 40,

                'altitud_centro'  => 4048.00,

                'usar_3d'         => false,

                'activo'          => true,

                'descripcion'     =>
                    'Laboratorio de Anatomía',

                'institucion'     =>
                    'Facultad Medicina UPEA',
            ],

            [
                'nombre'          => 'Auditorio Medicina',

                'latitud_centro'  => -16.496450,

                'longitud_centro' => -68.194550,

                'radio_metros'    => 60,

                'altitud_centro'  => 4048.00,

                'usar_3d'         => false,

                'activo'          => true,

                'descripcion'     =>
                    'Auditorio principal',

                'institucion'     =>
                    'Facultad Medicina UPEA',
            ],

            [
                'nombre'          => 'Laboratorio Bioquímica',

                'latitud_centro'  => -16.495980,

                'longitud_centro' => -68.194800,

                'radio_metros'    => 25,

                'altitud_centro'  => 4048.00,

                'usar_3d'         => false,

                'activo'          => true,

                'descripcion'     =>
                    'Laboratorio de Bioquímica',

                'institucion'     =>
                    'Facultad Medicina UPEA',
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
