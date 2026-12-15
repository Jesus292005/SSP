<?php

namespace Database\Seeders\Demo;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Usuarios del escenario demo (FR-039): 1 administradora, 4 staff y 20 padres, con nombres
 * en español (es_ES) y correos de dominios de ejemplo. La contraseña es aleatoria y no se usa: en el
 * modo demo se entra con "Entrar como…".
 */
class DemoUsuariosSeeder extends Seeder
{
    public function run(): void
    {
        $contrasena = fn (): array => ['password' => Str::random(40)];

        User::factory()->administradora()->state($contrasena)->create();
        User::factory()->count(4)->staff()->state($contrasena)->create();
        User::factory()->count(20)->padre()->state($contrasena)->create();
    }
}
