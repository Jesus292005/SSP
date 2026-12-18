<?php

namespace App\Http\Requests\Familias;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * "Cambiar contraseña" en "Mi cuenta" (002, historia 4; data-model.md). Sus errores van a la
 * bolsa "cambiarContrasena" para no mezclarse con la contraseña actual de los datos de contacto.
 */
class CambiarContrasenaRequest extends FormRequest
{
    /**
     * @var string
     */
    protected $errorBag = 'cambiarContrasena';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'contrasena_actual' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
        ];
    }
}
