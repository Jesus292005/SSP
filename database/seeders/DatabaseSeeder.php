<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Semillas para producción: la 001 no siembra nada.
 *
 * Los datos simulados se cargan con `demo:preparar` (solo en local), que ejecuta los
 * seeders de config('demo.seeders').
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        //
    }
}
