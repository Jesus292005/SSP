<?php

use App\Models\User;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\File;

// Historia 1 de la 002: vencimiento de la sesión (escenario 6; FR-007 y FR-008; research §8).

/**
 * Entre dos peticiones de una prueba, Laravel conserva en memoria la cuenta del guard y los
 * datos de la sesión. Se olvidan para que la siguiente petición lea la sesión guardada, como
 * en un navegador real, y el manejador decida si ya venció.
 */
function olvidarEstadoEnMemoria(): void
{
    app('auth')->forgetGuards();
    session()->flush();
}

it('configura la sesión como pide la constitución', function () {
    expect(config('session.lifetime'))->toBe(60)
        ->and(config('session.secure'))->toBeTrue()
        ->and(config('session.http_only'))->toBeTrue()
        ->and(config('session.same_site'))->toBe('lax')
        ->and(config('session.expire_on_close'))->toBeFalse();

    // Las pruebas usan sesiones en memoria (phpunit.xml); la aplicación, en la base de datos.
    $ejemplo = File::get(base_path('.env.example'));
    expect($ejemplo)->toContain("SESSION_DRIVER=database\n")
        ->toContain("SESSION_SECURE_COOKIE=true\n")
        ->not->toContain('SESSION_LIFETIME');
});

it('dura 60 minutos aunque el .env diga otra cosa', function () {
    // Dotenv vuelve a escribir al rearrancar las variables que cargó del .env; con un repositorio
    // nuevo (Env::enablePutenv() lo reinicia), el valor de la prueba se respeta, como en un servidor.
    $fijar = function (?string $valor): void {
        Env::enablePutenv();
        putenv($valor === null ? 'SESSION_LIFETIME' : "SESSION_LIFETIME={$valor}");
        if ($valor === null) {
            unset($_ENV['SESSION_LIFETIME'], $_SERVER['SESSION_LIFETIME']);
        } else {
            $_ENV['SESSION_LIFETIME'] = $_SERVER['SESSION_LIFETIME'] = $valor;
        }
    };

    try {
        $fijar('120');
        $this->refreshApplication();
        // La transacción de RefreshDatabase quedó en la aplicación anterior (ver arrancarCon).
        $this->refreshDatabase();

        expect(env('SESSION_LIFETIME'))->toBe('120')
            ->and(config('session.lifetime'))->toBe(60);
    } finally {
        $fijar(null);
    }
});

it('marca con una cookie sin datos personales que hubo sesión, y la quita al cerrarla', function () {
    $usuario = User::factory()->padre()->create();

    $this->post(route('login.store'), ['email' => $usuario->email, 'password' => 'password'])
        ->assertCookie('sesion_previa', '1');

    $this->post(route('cerrar-sesion'))->assertCookieExpired('sesion_previa');
});

it('avisa que la sesión venció a quien vuelve sin sesión después de haberla tenido', function () {
    $this->withCookie('sesion_previa', '1')
        ->get(route('familias.inicio'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('aviso.tipo', 'informativo')
        ->assertSessionHas('aviso.titulo', 'Tu sesión venció por inactividad')
        ->assertCookieExpired('sesion_previa');
});

it('no avisa de sesión vencida a quien nunca tuvo sesión', function () {
    $this->get(route('familias.inicio'))
        ->assertRedirect(route('login'))
        ->assertSessionMissing('aviso');
});

it('cierra el acceso después de 60 minutos sin actividad', function () {
    $usuario = User::factory()->padre()->create();
    $inicio = $this->post(route('login.store'), ['email' => $usuario->email, 'password' => 'password']);
    $cookieDeSesion = $inicio->getCookie(config('session.cookie'), false);

    $this->travel(61)->minutes();
    olvidarEstadoEnMemoria();

    $this->withUnencryptedCookie(config('session.cookie'), (string) $cookieDeSesion?->getValue())
        ->get(route('familias.inicio'))
        ->assertRedirect(route('login'));
});

it('sigue dando acceso antes de los 60 minutos', function () {
    $usuario = User::factory()->padre()->create();
    $inicio = $this->post(route('login.store'), ['email' => $usuario->email, 'password' => 'password']);
    $cookieDeSesion = $inicio->getCookie(config('session.cookie'), false);

    $this->travel(59)->minutes();
    olvidarEstadoEnMemoria();

    $this->withUnencryptedCookie(config('session.cookie'), (string) $cookieDeSesion?->getValue())
        ->get(route('familias.inicio'))
        ->assertOk();
});

it('responde 419 a un formulario enviado con la sesión vencida', function () {
    // En APP_ENV=testing Laravel no revisa el token; en local sí, como en producción.
    $this->arrancarCon('local', false);

    $this->post(route('cerrar-sesion'), ['_token' => 'token-de-una-sesion-que-ya-vencio'])
        ->assertStatus(419);
});
