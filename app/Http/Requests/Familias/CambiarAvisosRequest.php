<?php

namespace App\Http\Requests\Familias;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Avisos de nuevos eventos en "Mi cuenta" (002, historia 4; data-model.md, User.recibe_avisos).
 */
class CambiarAvisosRequest extends FormRequest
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
            'recibe_avisos' => ['required', 'boolean'],
        ];
    }
}
