<?php

namespace App\Http\Requests\Acceso;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * "Corregir mi correo" desde "Revisa tu correo" (002, FR-026a). Reglas de data-model.md,
 * columna "Corregir mi correo": la contraseña actual siempre es obligatoria y correcta.
 * La ruta ya está autorizada con el Gate verificar-correo-propio.
 */
class CorregirCorreoRequest extends FormRequest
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

        return [
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($cuenta->id)],
            'contrasena_actual' => ['required', 'string', 'current_password'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->mensajesDeContacto();
    }
}
