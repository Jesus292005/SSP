<?php

namespace App\Http\Requests\Administracion;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * "Cancelar evento" (007, FR-010): mensaje opcional para las familias. La autorización la da
 * EventoPolicy::cancelar en la ruta.
 */
class CancelarEventoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * El navegador envía los saltos de línea como \r\n; así cada uno cuenta como un carácter.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('mensaje'))) {
            $this->merge(['mensaje' => str_replace("\r\n", "\n", $this->input('mensaje'))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'mensaje' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
