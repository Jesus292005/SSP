<?php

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
        // Database\Seeders\Demo\DemoUsuariosSeeder::class se agrega en T060 (historia 4),
        // cuando exista la clase.
    ],

];
