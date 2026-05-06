<?php
// database/seeders/UserSeeder.php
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
    }
}
