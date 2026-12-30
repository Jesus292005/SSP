<?php

namespace App\Google;

use App\Excepciones\GoogleNoDisponible;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as UsuarioDeSocialite;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Throwable;

/**
 * Único lugar que habla con Google (004, research §2, §10 y §11).
 */
class Google
{
    /**
     * Sin las dos credenciales no se muestran el botón ni sus textos, y las rutas de Google
     * responden 404 (FR-002c).
     */
    public static function estaConfigurado(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    /**
     * Manda a la persona a Google, siempre con el selector de cuentas (FR-002a). El
     * Referrer-Policy evita que la dirección de la invitación llegue a Google (FR-025).
     */
    public function redirigir(): RedirectResponse
    {
        /** @var AbstractProvider $proveedor */
        $proveedor = Socialite::driver('google');

        $respuesta = $proveedor->with(['prompt' => 'select_account'])->enablePKCE()->redirect();
        $respuesta->headers->set('Referrer-Policy', 'no-referrer');

        return $respuesta;
    }

    /**
     * Lee la cuenta que eligió la persona al regresar de Google.
     *
     * @throws InvalidStateException si el regreso no corresponde a un proceso de este navegador.
     * @throws GoogleNoDisponible con cualquier otra falla.
     */
    public function leerCuenta(): CuentaDeGoogle
    {
        try {
            /** @var AbstractProvider $proveedor */
            $proveedor = Socialite::driver('google');
            /** @var UsuarioDeSocialite $usuario */
            $usuario = $proveedor->enablePKCE()->user();

            /** @var array<string, mixed> $datos */
            $datos = $usuario->getRaw();
            $id = (string) $usuario->getId();
            $correo = (string) $usuario->getEmail();
        } catch (InvalidStateException $error) {
            throw $error;
        } catch (Throwable $error) {
            throw new GoogleNoDisponible($error);
        }

        if ($id === '' || $correo === '') {
            throw new GoogleNoDisponible;
        }

        return new CuentaDeGoogle(
            id: $id,
            correo: $correo,
            // Google lo documenta como booleano y también como texto.
            correoVerificado: filter_var($datos['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN),
            nombre: trim((string) ($datos['given_name'] ?? '')),
            apellidos: trim((string) ($datos['family_name'] ?? '')),
        );
    }
}
