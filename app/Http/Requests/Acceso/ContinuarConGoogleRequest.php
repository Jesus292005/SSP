<?php

namespace App\Http\Requests\Acceso;

use App\Enums\OrigenConGoogle;
use App\Google\Google;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * "Continuar con Google" desde "Iniciar sesión" o "Crea tu cuenta" (004). La activación de staff
 * empieza en su propia ruta, que revisa la invitación.
 */
class ContinuarConGoogleRequest extends FormRequest
{
    public function authorize(): bool
    {
        abort_unless(Google::estaConfigurado(), 404);

        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'origen' => ['required', Rule::enum(OrigenConGoogle::class)->except(OrigenConGoogle::Activacion)],
        ];
    }

    public function origen(): OrigenConGoogle
    {
        return OrigenConGoogle::from($this->string('origen')->toString());
    }
}
