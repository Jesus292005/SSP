<?php

namespace App\Http\Requests\Administracion;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * "Asignar staff" (007, historia 3). La autorización la da EventoPolicy::asignarStaff en la ruta.
 */
class AsignarStaffRequest extends FormRequest
{
    use EligeStaff;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->reglasDelStaff();
    }
}
