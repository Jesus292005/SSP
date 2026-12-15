<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Blade;

// El modo demo solo existe con APP_ENV=local y DEMO_ACTIVO=true (FR-037, FR-043, SC-006).
// La aplicación se arranca de nuevo con cada combinación, porque las rutas y el comando se
// registran al arrancar (Tests\TestCase::arrancarCon).

it('no existe fuera de local o con la bandera apagada', function (string $entorno, bool $demoActivo) {
    $this->arrancarCon($entorno, $demoActivo);

    $this->get('/demo/entrar-como')->assertNotFound();
    $this->post('/demo/entrar-como', ['user_id' => 1])->assertNotFound();

    expect(Artisan::all())->not->toHaveKey('demo:preparar')
        ->and(Blade::render('<x-aviso-modo-demo />'))->not->toContain('Modo demo');
})->with([
    'producción con la bandera encendida' => ['production', true],
    'local con la bandera apagada' => ['local', false],
    'pruebas con la bandera encendida' => ['testing', true],
]);

it('existe en local con la bandera encendida', function () {
    $this->arrancarCon('local', true);

    $this->get('/demo/entrar-como')->assertOk();

    expect(Artisan::all())->toHaveKey('demo:preparar')
        ->and(Blade::render('<x-aviso-modo-demo />'))->toContain('Modo demo')
        ->toContain(route('demo.selector'));
});
