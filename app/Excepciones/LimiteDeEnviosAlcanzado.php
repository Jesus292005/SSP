<?php

namespace App\Excepciones;

use App\Enums\TipoAviso;
use Illuminate\Http\RedirectResponse;
use RuntimeException;

/**
 * La administradora llegó a 30 envíos de correo en la última hora (003, research §4; S-04).
 * Responde como los límites de la 002: regresa con lo escrito y el aviso "Espera unos minutos",
 * sin guardar ni enviar nada.
 */
class LimiteDeEnviosAlcanzado extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Se alcanzó el límite de envíos de correo de la administradora.');
    }

    public function render(): RedirectResponse
    {
        return back()->withInput()->with('aviso', [
            'tipo' => TipoAviso::Advertencia->value,
            'titulo' => 'Espera unos minutos',
            'texto' => 'Hiciste varios intentos seguidos. Espera unos minutos antes de volver a intentarlo.',
        ]);
    }
}
