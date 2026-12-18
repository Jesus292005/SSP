<?php

namespace App\Http\Requests\Acceso;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * "Crea una nueva contraseña" con el enlace del correo 2 (002, historia 3; data-model.md).
 * El correo llega en un campo oculto, nunca en la dirección. Quien tiene el enlace está
 * autorizado: el broker revisa el token.
 */
class CrearNuevaContrasenaRequest extends FormRequest
{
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
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
        ];
    }
}
