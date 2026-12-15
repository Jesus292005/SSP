<?php

// Reglas de la constitución ("Convenciones de código" y "Seguridad") comprobadas en cada
// ejecución de Pest, para que no dependan de la revisión a mano.

arch('no quedan funciones de depuración')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'print_r'])
    ->not->toBeUsed();

arch('las acciones tienen un solo método público: ejecutar')
    ->expect('App\Acciones')
    ->toBeClasses()
    ->toHaveMethod('ejecutar')
    ->not->toHavePublicMethodsBesides(['__construct', 'ejecutar']);

arch('app/Enums solo contiene enums')
    ->expect('App\Enums')
    ->toBeEnums();

// FR-048: ningún dato personal ni de menores en los registros técnicos. La forma más segura
// de garantizarlo es que el código de app/ no escriba en el log. Si una funcionalidad necesita
// registrar algo técnico, se propone una excepción explícita a esta regla.
arch('app/ no escribe en los registros técnicos')
    ->expect('App')
    ->not->toUse([
        'Illuminate\Support\Facades\Log',
        'Psr\Log\LoggerInterface',
        'logger',
        'info',
    ]);

arch('los controladores no consultan la base de datos directamente')
    ->expect('App\Http\Controllers')
    ->not->toUse('Illuminate\Support\Facades\DB');
