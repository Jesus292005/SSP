<?php

namespace App\Http\Requests\Acceso;

use Illuminate\Support\Str;

/**
 * Normalización común del correo y el teléfono antes de validar (research §13; FR-014 y FR-015):
 * el correo en minúsculas y sin espacios, y el teléfono sin espacios ni guiones.
 */
trait NormalizaContacto
{
    protected function normalizarContacto(): void
    {
        $cambios = [];

        if (is_string($this->input('email'))) {
            $cambios['email'] = Str::lower(trim($this->input('email')));
        }

        if (is_string($this->input('telefono'))) {
            $cambios['telefono'] = str_replace([' ', '-'], '', $this->input('telefono'));
        }

        $this->merge($cambios);
    }

    /**
     * Mensaje propio para un correo ya registrado (escenario 3 de la historia 2).
     *
     * @return array<string, string>
     */
    protected function mensajesDeContacto(): array
    {
        return [
            'email.unique' => 'Ya existe una cuenta con este correo. Inicia sesión o recupera tu contraseña.',
        ];
    }
}
