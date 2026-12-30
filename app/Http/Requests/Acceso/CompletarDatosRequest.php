<?php

namespace App\Http\Requests\Acceso;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * "Completa tus datos" (004, historia 2). El correo y el identificador de Google salen de la
 * sesión: si llegan en la petición, se ignoran.
 */
class CompletarDatosRequest extends FormRequest
{
    use NormalizaContacto;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizarContacto();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100'],
            'apellido_paterno' => ['required', 'string', 'max:100'],
            'apellido_materno' => ['nullable', 'string', 'max:100'],
            'telefono' => ['required', 'digits:10'],
        ];
    }
}
