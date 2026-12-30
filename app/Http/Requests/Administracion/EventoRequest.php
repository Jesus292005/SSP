<?php

namespace App\Http\Requests\Administracion;

use App\Enums\EstadoEvento;
use App\Models\Evento;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * "Crear evento" y "Editar evento" (007, FR-002 a FR-005; data-model.md). El horario y el lugar son
 * obligatorios si se abren las inscripciones al guardar o si ya están abiertas. El cupo contra los
 * confirmados lo revisa EditarEvento con la fila bloqueada. La autorización la da EventoPolicy en la ruta.
 */
class EventoRequest extends FormRequest
{
    use EligeStaff;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * El navegador envía los saltos de línea como \r\n; con uno solo, volver a guardar el mismo texto
     * no cuenta como cambio.
     */
    protected function prepareForValidation(): void
    {
        foreach (['tematica', 'que_llevar'] as $campo) {
            if (is_string($this->input($campo))) {
                $this->merge([$campo => str_replace("\r\n", "\n", $this->input($campo))]);
            }
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $obligatorioSiSeAbre = $this->debeEstarCompleto() ? 'required' : 'nullable';

        return [
            'nombre' => ['nullable', 'string', 'max:120'],
            'fecha' => ['required', 'date_format:Y-m-d', ...($this->conservaLaFecha() ? [] : ['after_or_equal:today'])],
            'hora_inicio' => [$obligatorioSiSeAbre, 'date_format:H:i', 'required_with:hora_fin'],
            'hora_fin' => [$obligatorioSiSeAbre, 'date_format:H:i', 'required_with:hora_inicio', 'after:hora_inicio'],
            'lugar' => [$obligatorioSiSeAbre, 'string', 'max:255'],
            'tematica' => ['nullable', 'string', 'max:2000'],
            'que_llevar' => ['nullable', 'string', 'max:2000'],
            'cupo' => ['required', 'integer', 'between:1,999'],
            ...$this->reglasDelStaff(),
            'abrir' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['nombre' => 'nombre del evento'];
    }

    /**
     * Datos del evento, con nulos en los que quedaron vacíos.
     *
     * @return array{nombre: string|null, fecha: string, hora_inicio: string|null, hora_fin: string|null, lugar: string|null, tematica: string|null, que_llevar: string|null, cupo: int}
     */
    public function datosDelEvento(): array
    {
        return [
            'nombre' => $this->validated('nombre'),
            'fecha' => $this->validated('fecha'),
            'hora_inicio' => $this->validated('hora_inicio'),
            'hora_fin' => $this->validated('hora_fin'),
            'lugar' => $this->validated('lugar'),
            'tematica' => $this->validated('tematica'),
            'que_llevar' => $this->validated('que_llevar'),
            'cupo' => (int) $this->validated('cupo'),
        ];
    }

    /**
     * "Abrir inscripciones al guardar", que solo existe en los borradores.
     */
    public function debeAbrir(): bool
    {
        return $this->boolean('abrir') && ! $this->yaEstaAbierto();
    }

    private function debeEstarCompleto(): bool
    {
        return $this->debeAbrir() || $this->yaEstaAbierto();
    }

    private function yaEstaAbierto(): bool
    {
        return $this->evento()?->estado === EstadoEvento::InscripcionesAbiertas;
    }

    /**
     * Un evento cuya fecha ya pasó se puede guardar sin cambiarla, pero no abrir (FR-004).
     */
    private function conservaLaFecha(): bool
    {
        return ! $this->debeAbrir() && $this->evento()?->fecha->format('Y-m-d') === $this->input('fecha');
    }

    private function evento(): ?Evento
    {
        $evento = $this->route('evento');

        return $evento instanceof Evento ? $evento : null;
    }
}
