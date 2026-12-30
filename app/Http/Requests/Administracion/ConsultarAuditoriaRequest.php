<?php

namespace App\Http\Requests\Administracion;

use App\Acciones\ConsultarAuditoria;
use App\Enums\AccionAuditada;
use App\Enums\ElementoAuditado;
use App\Enums\GrupoDeAcciones;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

/**
 * Filtros de "Auditoría" (016, FR-011 a FR-016; data-model.md, "Filtros"). Llegan en la dirección, como
 * identificadores y códigos, nunca como nombres. La autorización la da RegistroAuditoriaPolicy en la ruta.
 */
class ConsultarAuditoriaRequest extends FormRequest
{
    private const FILTROS = ['persona', 'accion', 'desde', 'hasta', 'elemento', 'elemento_id', 'page'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Un filtro que no es texto (`?persona[]=1`) solo llega si alguien altera la dirección: se ignora.
     */
    protected function prepareForValidation(): void
    {
        foreach (self::FILTROS as $filtro) {
            if (! is_string($this->input($filtro))) {
                $this->merge([$filtro => null]);
            }
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $hasta = ['nullable', 'date_format:Y-m-d'];

        if ($this->filled('desde')) {
            $hasta[] = 'after_or_equal:desde';
        }

        return [
            'persona' => ['nullable', $this->personaConocida(...)],
            'accion' => ['nullable', $this->accionConocida(...)],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => $hasta,
            'elemento' => ['nullable', 'required_with:elemento_id', Rule::enum(ElementoAuditado::class)],
            'elemento_id' => ['nullable', 'required_with:elemento', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'between:1,1000000'],
        ];
    }

    /**
     * Los filtros elegidos, sin los vacíos ni la página.
     *
     * @return array{persona?: string, accion?: string, desde?: string, hasta?: string, elemento?: string, elemento_id?: string}
     */
    public function filtros(): array
    {
        /** @var array{persona?: string, accion?: string, desde?: string, hasta?: string, elemento?: string, elemento_id?: string} $filtros */
        $filtros = array_filter($this->safe()->except('page'), fn (?string $valor): bool => $valor !== null);

        return $filtros;
    }

    /**
     * Regresa a la lista sin los filtros: volver a la misma dirección, que no es válida, causaría un
     * ciclo. Conserva el elemento que se estaba viendo (research §6).
     */
    protected function failedValidation(Validator $validator): never
    {
        $elemento = $validator->errors()->hasAny(['elemento', 'elemento_id'])
            ? []
            : array_filter($this->only(['elemento', 'elemento_id']));

        throw new HttpResponseException(
            redirect()->route('administracion.auditoria', $elemento)
                ->withInput($this->only(['persona', 'accion', 'desde', 'hasta']))
                ->withErrors($validator),
        );
    }

    private function personaConocida(string $atributo, string $valor, Closure $falla): void
    {
        $esConocida = in_array($valor, [ConsultarAuditoria::PERSONA_ELIMINADA, ConsultarAuditoria::SIN_CUENTA], true)
            || (ctype_digit($valor) && User::query()->whereKey($valor)->exists());

        if (! $esConocida) {
            $falla('validation.exists')->translate();
        }
    }

    private function accionConocida(string $atributo, string $valor, Closure $falla): void
    {
        $esConocida = str_starts_with($valor, ConsultarAuditoria::PREFIJO_DE_GRUPO)
            ? GrupoDeAcciones::tryFrom(substr($valor, strlen(ConsultarAuditoria::PREFIJO_DE_GRUPO))) !== null
            : AccionAuditada::tryFrom($valor) !== null;

        if (! $esConocida) {
            $falla('validation.exists')->translate();
        }
    }
}
