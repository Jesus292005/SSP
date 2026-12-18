<?php

namespace Database\Seeders\Demo;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Escenario demo de la 002 (research §15): un padre con el correo sin verificar, para mostrar
 * "Revisa tu correo" al entrar con "Entrar como…". Los teléfonos de los demás padres ya los
 * pone UserFactory.
 */
class DemoAccesoSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->padre()->unverified()->create(['password' => Str::random(40)]);
    }
}
