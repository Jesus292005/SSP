<?php

namespace App\Http\Requests\Administracion;

use App\Enums\EstadoCuentaStaff;
use App\Http\Requests\Acceso\NormalizaContacto;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * "Editar" una cuenta de staff (003, historia 4; FR-014 y FR-014a). El correo solo se valida y se
 * usa si la invitación no se ha aceptado; en una cuenta activa o desactivada se ignora aunque
 * llegue. La autorización la da StaffPolicy::editar en la ruta.
 */
class EditarCuentaDeStaffRequest extends FormRequest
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
        $reglas = [
            'nombre' => ['required', 'string', 'max:100'],
            'apellido_paterno' => ['required', 'string', 'max:100'],
            'apellido_materno' => ['nullable', 'string', 'max:100'],
        ];

        if ($this->cuentaConInvitacionSinAceptar()) {
            $reglas['email'] = ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->cuenta()->id)];
        }

        return $reglas;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Ya existe una cuenta con este correo.',
        ];
    }

    private function cuentaConInvitacionSinAceptar(): bool
    {
        return $this->cuenta()->estado_staff === EstadoCuentaStaff::InvitacionEnviada;
    }

    private function cuenta(): User
    {
        /** @var User $cuenta */
        $cuenta = $this->route('cuenta');

        return $cuenta;
    }
}
