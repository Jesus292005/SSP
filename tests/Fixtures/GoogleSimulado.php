<?php

namespace Tests\Fixtures;

use App\Enums\OrigenConGoogle;
use App\Google\ProcesoConGoogle;
use Closure;
use Illuminate\Testing\TestResponse;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as UsuarioDeSocialite;

/**
 * Sustituye a Google en las pruebas de la 004: nada sale a la red.
 */
class GoogleSimulado
{
    public const ID = '100000000000000000001';

    /**
     * Regresa de Google con la cuenta indicada, como si la persona hubiera empezado en $origen.
     *
     * @param  array<string, mixed>  $datos  Cambios a los datos que devuelve Google.
     */
    public static function regresar(string $correo, OrigenConGoogle $origen = OrigenConGoogle::IniciarSesion, string $id = self::ID, array $datos = []): TestResponse
    {
        self::responder($correo, $id, $datos);
        test()->post(route('google.continuar'), ['origen' => $origen->value])->assertRedirectContains('socialite.fake');

        return test()->get(route('google.regreso'));
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public static function responder(string $correo, string $id = self::ID, array $datos = []): void
    {
        $datos = array_merge([
            'sub' => $id,
            'email' => $correo,
            'email_verified' => true,
            'given_name' => 'Laura',
            'family_name' => 'Castro Méndez',
        ], $datos);

        Socialite::fake('google', (new UsuarioDeSocialite)->setRaw($datos)->map(['id' => $datos['sub'], 'email' => $datos['email']]));
    }

    /**
     * @param  Closure(): never  $falla
     */
    public static function fallar(Closure $falla): void
    {
        Socialite::fake('google', $falla);
    }

    /**
     * Pone un proceso en la sesión sin pasar por el botón.
     */
    public static function enProceso(OrigenConGoogle $origen = OrigenConGoogle::IniciarSesion): void
    {
        (new ProcesoConGoogle(session()->driver()))->iniciar($origen);
    }
}
