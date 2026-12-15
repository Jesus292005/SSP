<?php

namespace Tests\Fixtures;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeder de prueba para comprobar que demo:preparar ejecuta los seeders en orden:
 * guarda cuántos usuarios había cuando le tocó ejecutarse.
 */
class SeederDePrueba extends Seeder
{
    public static ?int $usuariosAlEjecutarse = null;

    public function run(): void
    {
        self::$usuariosAlEjecutarse = User::count();
    }
}
