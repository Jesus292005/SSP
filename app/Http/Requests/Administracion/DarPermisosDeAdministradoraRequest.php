<?php

namespace App\Http\Requests\Administracion;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * "Dar permisos de administradora" (003, historia 5; research §7). Las fechas llegan de campos
 * datetime-local, sin segundos ni zona, y se interpretan en la zona de la aplicación
 * (America/Tijuana). El inicio se compara con el inicio del minuto actual para aceptar "ahora mismo".
 *
 * El cruce con otra suplencia lo revisa la acción, con la cuenta bloqueada. La autorización
 * (administradora y cuenta activa) la da StaffPolicy::darPermisosDeAdministradora en la ruta.
 */
class DarPermisosDeAdministradoraRequest extends FormRequest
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
            'inicio' => ['required', 'date', 'after_or_equal:'.now()->startOfMinute()->format('Y-m-d H:i:s')],
            'fin' => ['required', 'date', 'after:inicio'],
        ];
    }
}
