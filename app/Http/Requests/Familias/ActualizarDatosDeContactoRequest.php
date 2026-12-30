<?php

namespace App\Http\Requests\Familias;

use App\Http\Requests\Acceso\NormalizaContacto;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Datos de contacto en "Mi cuenta" (002, historia 4). Reglas de data-model.md, columna
 * "Mi cuenta": la contraseña actual solo se pide, y debe ser correcta, si cambia el correo.
 * La ruta ya está autorizada con el Gate acceder-como-rol.
 */
class ActualizarDatosDeContactoRequest extends FormRequest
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
        /** @var User $cuenta */
        $cuenta = $this->user();
        $cambiaElCorreo = Str::lower((string) $this->input('email')) !== $cuenta->email;

        return [
            'nombre' => ['required', 'string', 'max:100'],
            'apellido_paterno' => ['required', 'string', 'max:100'],
            'apellido_materno' => ['nullable', 'string', 'max:100'],
            'telefono' => ['required', 'digits:10'],
            // Sin contraseña no hay con qué confirmar el cambio de correo (004, FR-020).
            'email' => $cuenta->tieneContrasena()
                ? ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($cuenta->id)]
                : ['required', Rule::in([$cuenta->email])],
            'contrasena_actual' => $cambiaElCorreo && $cuenta->tieneContrasena() ? ['required', 'string', 'current_password'] : ['nullable'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->mensajesDeContacto(),
            'email.in' => 'Crea una contraseña antes de cambiar tu correo.',
            'contrasena_actual.required' => 'Escribe tu contraseña actual para cambiar tu correo.',
        ];
    }
}
