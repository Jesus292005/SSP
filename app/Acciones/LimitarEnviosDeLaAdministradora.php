<?php

namespace App\Acciones;

use App\Excepciones\LimiteDeEnviosAlcanzado;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Límite de 30 correos por hora por administradora (003, research §4; S-04). Lo comparten
 * "Reenviar invitación", "Enviar correo para restablecer la contraseña" y cambiar el correo de una
 * invitación en "Editar". Se aplica aquí y no con un throttle de ruta, porque "Editar" solo cuenta
 * cuando cambia el correo.
 *
 * El envío cuenta solo si termina bien: si el correo falla, la excepción sale antes de sumar.
 */
class LimitarEnviosDeLaAdministradora
{
    public const PREFIJO_DE_LA_CLAVE = 'envios-de-la-administradora|';

    public const MAXIMO = 30;

    public const SEGUNDOS = 3600;

    /**
     * @template T
     *
     * @param  Closure(): T  $envio
     * @return T
     *
     * @throws LimiteDeEnviosAlcanzado si ya hizo 30 envíos en la última hora.
     */
    public function ejecutar(User $administradora, Closure $envio): mixed
    {
        $resultado = null;

        $permitido = RateLimiter::attempt(
            self::PREFIJO_DE_LA_CLAVE.$administradora->id,
            self::MAXIMO,
            function () use ($envio, &$resultado): bool {
                $resultado = $envio();

                return true;
            },
            self::SEGUNDOS,
        );

        if ($permitido === false) {
            throw new LimiteDeEnviosAlcanzado;
        }

        return $resultado;
    }
}
