<?php

namespace App\Http\Requests\Administracion;

use App\Enums\EstadoEvento;
use App\Http\Requests\Acceso\NormalizaContacto;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * "Invitar staff" (003, FR-001 y FR-002). Sin teléfono. Los errores van a la bolsa "invitar"
 * para que la ventana se vuelva a abrir sola. La autorización la da StaffPolicy::invitar en la ruta.
 */
class InvitarStaffRequest extends FormRequest
{
    use NormalizaContacto;

    /**
     * @var string
     */
    protected $errorBag = 'invitar';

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
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            // "Asignar a eventos (opcional)" (007, FR-024).
            'eventos' => ['nullable', 'array'],
            'eventos.*' => ['integer', Rule::exists('eventos', 'id')
                ->whereIn('estado', [EstadoEvento::Borrador->value, EstadoEvento::InscripcionesAbiertas->value])],
        ];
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

    /**
     * @return list<int>
     */
    public function eventosElegidos(): array
    {
        return array_values(array_map(intval(...), $this->validated('eventos') ?? []));
    }
}
