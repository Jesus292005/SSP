<?php

use Illuminate\Support\Facades\DB;

// FR-006: las pruebas corren contra el mismo motor que la aplicación (MySQL),
// en la base "testing" que crea Sail, nunca en la base de desarrollo.
it('usa MySQL y la base de datos de pruebas', function () {
    expect(DB::connection()->getDriverName())->toBe('mysql')
        ->and(DB::connection()->getDatabaseName())->toBe('testing');
});
