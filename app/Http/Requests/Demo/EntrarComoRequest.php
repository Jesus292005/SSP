<?php

namespace App\Http\Requests\Demo;

use App\Enums\EstadoCuentaStaff;
use App\Enums\TipoAviso;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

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
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            // 003: una cuenta de staff sin activar o desactivada no puede entrar (research §3).
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where(
                fn (Builder $consulta) => $consulta->where(
                    fn (Builder $condicion) => $condicion->whereNull('estado_staff')->orWhereNotIn('estado_staff', EstadoCuentaStaff::sinAcceso()),
                ),
            )],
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
            'texto' => 'Ese usuario ya no existe o no puede entrar. Vuelve a preparar el escenario o elige otro.',
        ]));
    }
}
