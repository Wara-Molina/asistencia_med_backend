<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // ── Admin ──────────────────────────────────────────────
        User::create([
            'name'                 => 'Administrador Sistema',
            'email'                => 'admin@med.edu.bo',
            'password'             => Hash::make('admin123'),
            'rol'                  => 'admin',
            'codigo_institucional' => 'ADM-001',
            'telefono'             => '70000001',
            'activo'               => true,
        ]);

        // ── Docentes ───────────────────────────────────────────
        $docentes = [
            ['name' => 'Dr. Carlos Mamani',    'email' => 'c.mamani@med.edu.bo',    'codigo' => 'DOC-001'],
            ['name' => 'Dra. Rosa Quispe',     'email' => 'r.quispe@med.edu.bo',    'codigo' => 'DOC-002'],
            ['name' => 'Dr. Luis Fernández',   'email' => 'l.fernandez@med.edu.bo', 'codigo' => 'DOC-003'],
        ];

        foreach ($docentes as $d) {
            User::create([
                'name'                 => $d['name'],
                'email'                => $d['email'],
                'password'             => Hash::make('docente123'),
                'rol'                  => 'docente',
                'codigo_institucional' => $d['codigo'],
                'telefono'             => '7' . rand(1000000, 9999999),
                'activo'               => true,
            ]);
        }

        // ── Estudiantes ────────────────────────────────────────
        $estudiantes = [
            ['name' => 'Ana Torrez',       'email' => 'a.torrez@est.med.edu.bo',   'codigo' => 'EST-2021-001'],
            ['name' => 'Pedro Huanca',     'email' => 'p.huanca@est.med.edu.bo',   'codigo' => 'EST-2021-002'],
            ['name' => 'María Condori',    'email' => 'm.condori@est.med.edu.bo',  'codigo' => 'EST-2021-003'],
            ['name' => 'Jorge Apaza',      'email' => 'j.apaza@est.med.edu.bo',    'codigo' => 'EST-2021-004'],
            ['name' => 'Lucía Flores',     'email' => 'l.flores@est.med.edu.bo',   'codigo' => 'EST-2021-005'],
            ['name' => 'Ricardo Mamani',   'email' => 'r.mamani@est.med.edu.bo',   'codigo' => 'EST-2022-001'],
            ['name' => 'Sofía Quisbert',   'email' => 's.quisbert@est.med.edu.bo', 'codigo' => 'EST-2022-002'],
            ['name' => 'Daniel Choque',    'email' => 'd.choque@est.med.edu.bo',   'codigo' => 'EST-2022-003'],
            ['name' => 'Valeria Lima',     'email' => 'v.lima@est.med.edu.bo',     'codigo' => 'EST-2022-004'],
            ['name' => 'Andrés Vargas',    'email' => 'a.vargas@est.med.edu.bo',   'codigo' => 'EST-2022-005'],
        ];

        foreach ($estudiantes as $e) {
            User::create([
                'name'                 => $e['name'],
                'email'                => $e['email'],
                'password'             => Hash::make('estudiante123'),
                'rol'                  => 'estudiante',
                'codigo_institucional' => $e['codigo'],
                'telefono'             => '6' . rand(1000000, 9999999),
                'activo'               => true,
            ]);
        }
    }
}
