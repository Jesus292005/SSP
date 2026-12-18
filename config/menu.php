<?php

/*
| Opciones del menú lateral (FR-017). Es el único lugar donde se declaran: cada
| funcionalidad agrega aquí la suya, sin tocar el layout.
|
| Filtrar el menú es solo presentación: cada ruta lleva además su propia autorización.
|
| Formato de cada opción:
|
|   [
|       'texto' => 'Eventos',
|       'icono' => 'calendario',            // vista de resources/views/components/iconos/
|       'ruta' => 'eventos.index',          // nombre de la ruta
|       'roles' => ['administradora'],      // valores del enum App\Enums\RolEfectivo, como texto
|                                           // (incluye 'suplente' desde la 003)
|       'indicador' => App\...\MiIndicador::class,  // opcional: clase invocable que recibe
|                                           // al User y devuelve bool (punto verde, 009)
|   ],
|
| Los roles van como texto, y el indicador como nombre de clase, para que
| `config:cache` funcione sin serializar enums ni closures.
*/
return [

    'opciones' => [
        // 002: la cuenta propia del padre.
        ['texto' => 'Mi cuenta', 'icono' => 'usuario', 'ruta' => 'familias.mi-cuenta', 'roles' => ['padre']],
    ],

];
