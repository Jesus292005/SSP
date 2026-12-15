<?php

namespace App\Http\Requests\Demo;

use App\Enums\TipoAviso;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Elección de usuario en "Entrar como…". Solo existe con el modo demo activo, por eso no
 * pide más autorización que la de la ruta.
 */
class EntrarComoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ];
    }

    /**
     * Vuelve al selector con un aviso breve, como pide contracts/rutas.md.
     */
    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(redirect()->route('demo.selector')->with('aviso', [
            'tipo' => TipoAviso::Error->value,
            'titulo' => 'No se pudo entrar',
            'texto' => 'Ese usuario ya no existe. Vuelve a preparar el escenario o elige otro.',
        ]));
    }
}
