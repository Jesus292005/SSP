<?php

use Database\Seeders\Demo\DemoAccesoSeeder;
use Database\Seeders\Demo\DemoAuditoriaSeeder;
use Database\Seeders\Demo\DemoEventosSeeder;
use Database\Seeders\Demo\DemoStaffSeeder;
use Database\Seeders\Demo\DemoUsuariosSeeder;

/*
| Modo demo: datos simulados y "Entrar como…" sin contraseña.
| Solo funciona con APP_ENV=local y DEMO_ACTIVO=true (App\Demo\ModoDemo::estaActivo()).
| Fuera de esas condiciones, sus rutas y su comando no existen (FR-037).
*/
return [

    'activo' => (bool) env('DEMO_ACTIVO', false),

    /*
    | Seeders que ejecuta `demo:preparar`, en este orden. Cada funcionalidad agrega
    | el suyo al final de la lista (FR-038).
    */
    'seeders' => [
        DemoUsuariosSeeder::class, // 001
        DemoAccesoSeeder::class, // 002
        DemoStaffSeeder::class, // 003
        DemoEventosSeeder::class, // 007
        DemoAuditoriaSeeder::class, // 016
    ],

];
