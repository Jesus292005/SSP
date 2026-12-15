<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

// Páginas de error propias (FR-049 a FR-052). Ver contracts/rutas.md, "Páginas de error".

const SECRETO_DE_LA_FALLA = 'consulta-secreta-tabla-menores';

beforeEach(function () {
    Route::middleware('web')->group(function () {
        Route::get('/prueba/prohibido', fn () => abort(403));
        Route::get('/prueba/sesion-vencida', fn () => abort(419));
        Route::get('/prueba/falla', fn () => throw new RuntimeException(SECRETO_DE_LA_FALLA));
    });
});

it('muestra la 403 con sesión dentro del layout con el menú y un enlace a su inicio', function () {
    $this->actingAs(User::factory()->staff()->create())
        ->get('/prueba/prohibido')
        ->assertForbidden()
        ->assertSee('id="menu-lateral"', false)
        ->assertSee('No tienes permiso para ver esta página')
        ->assertSee('href="'.route('staff.inicio').'"', false);
});

it('muestra la 403 cuando un rol abre la página de otro rol', function () {
    $this->actingAs(User::factory()->padre()->create())
        ->get('/administracion')
        ->assertForbidden()
        ->assertSee('No tienes permiso para ver esta página')
        ->assertSee('href="'.route('familias.inicio').'"', false);
});

it('muestra la 403 sin sesión con el layout público y un enlace a la entrada', function () {
    $this->get('/prueba/prohibido')
        ->assertForbidden()
        ->assertDontSee('id="menu-lateral"', false)
        ->assertSee('No tienes permiso para ver esta página')
        ->assertSee('href="'.route('entrada').'"', false);
});

it('muestra la 404 de una dirección inexistente con el menú si hay sesión', function () {
    $this->actingAs(User::factory()->administradora()->create())
        ->get('/no-existe/esta-pagina')
        ->assertNotFound()
        ->assertSee('id="menu-lateral"', false)
        ->assertSee('No encontramos esta página')
        ->assertSee('href="'.route('administracion.inicio').'"', false);
});

it('responde 404 y no 405 a cualquier método en una dirección inexistente', function (string $metodo) {
    $this->call($metodo, '/no-existe/esta-pagina')->assertNotFound();
})->with(['POST', 'PUT', 'PATCH', 'DELETE']);

it('responde 404 sin token CSRF fuera de pruebas en una dirección inexistente', function () {
    $this->arrancarCon('local', false);

    $this->post('/no-existe/esta-pagina')->assertNotFound();
    // Las rutas reales conservan la verificación.
    $this->post('/cerrar-sesion')->assertStatus(419);
});

it('muestra la 404 sin sesión con los logotipos y sin menú', function () {
    $this->get('/no-existe/esta-pagina')
        ->assertNotFound()
        ->assertDontSee('id="menu-lateral"', false)
        ->assertSee('data-componente="logotipos"', false)
        ->assertSee('No encontramos esta página')
        ->assertSee('href="'.route('entrada').'"', false);
});

it('muestra la 419 sin menú y con el enlace "Vuelve a entrar"', function () {
    $this->actingAs(User::factory()->staff()->create())
        ->get('/prueba/sesion-vencida')
        ->assertStatus(419)
        ->assertDontSee('id="menu-lateral"', false)
        ->assertSee('Tu sesión venció')
        ->assertSee('Vuelve a entrar')
        ->assertSee('href="'.route('entrada').'"', false);
});

it('muestra la 419 al enviar un formulario sin token válido fuera de pruebas', function () {
    $this->arrancarCon('local', false);

    $this->post('/cerrar-sesion')
        ->assertStatus(419)
        ->assertSee('Tu sesión venció');
});

it('muestra la 500 en español, sin menú y sin detalles internos', function () {
    config(['app.debug' => false]);

    $respuesta = $this->actingAs(User::factory()->staff()->create())->get('/prueba/falla');

    $respuesta->assertStatus(500)
        ->assertSee('Algo salió mal')
        ->assertDontSee('id="menu-lateral"', false)
        ->assertSee('href="'.route('raiz').'"', false);

    $html = $respuesta->getContent();
    expect($html)->not->toContain(SECRETO_DE_LA_FALLA)
        ->not->toContain('RuntimeException')
        ->not->toContain(base_path())
        ->not->toContain('.php');
});

it('no imprime el mensaje de la excepción en ninguna vista de error', function () {
    foreach (['403', '404', '419', '500'] as $codigo) {
        expect(file_get_contents(resource_path("views/errors/{$codigo}.blade.php")))
            ->not->toContain('getMessage')
            ->not->toContain('{!!');
    }

    expect(file_get_contents(resource_path('views/errors/500.blade.php')))
        ->not->toContain('auth(')
        ->not->toContain('@auth');
});
