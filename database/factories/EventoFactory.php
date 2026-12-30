<?php

namespace Database\Factories;

use App\Enums\EstadoEvento;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Eventos simulados (007). Por defecto, un borrador completo dentro de tres semanas.
 *
 * @extends Factory<Evento>
 */
class EventoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'fecha' => today()->addWeeks(3)->format('Y-m-d'),
            'nombre' => fn (array $attributes): string => Evento::nombrePorFecha(Carbon::parse($attributes['fecha'])),
            'hora_inicio' => '09:00',
            'hora_fin' => '13:00',
            'lugar' => 'E40 Sala A',
            'tematica' => 'Experimentos de física con materiales de casa.',
            'que_llevar' => 'Agua y una gorra.',
            'cupo' => 25,
            'estado' => EstadoEvento::Borrador,
            'token_entrada' => Str::random(64),
            'secreto_salida' => Str::random(64),
            'creado_por' => User::factory()->administradora(),
        ];
    }

    /**
     * Borrador con solo fecha y cupo.
     */
    public function incompleto(): static
    {
        return $this->state(fn (array $attributes) => [
            'hora_inicio' => null,
            'hora_fin' => null,
            'lugar' => null,
            'tematica' => null,
            'que_llevar' => null,
        ]);
    }

    public function inscripcionesAbiertas(): static
    {
        return $this->state(fn (array $attributes) => [
            'estado' => EstadoEvento::InscripcionesAbiertas,
            'inscripciones_abiertas_en' => now()->subWeek(),
        ]);
    }

    public function enCurso(): static
    {
        return $this->inscripcionesAbiertas()->state(fn (array $attributes) => [
            'fecha' => today()->format('Y-m-d'),
            'estado' => EstadoEvento::EnCurso,
            'comenzado_en' => now(),
        ]);
    }

    public function finalizado(): static
    {
        return $this->inscripcionesAbiertas()->state(fn (array $attributes) => [
            'fecha' => today()->subMonth()->format('Y-m-d'),
            'estado' => EstadoEvento::Finalizado,
            'comenzado_en' => now()->subMonth(),
            'finalizado_en' => now()->subMonth(),
        ]);
    }

    public function cancelado(): static
    {
        return $this->inscripcionesAbiertas()->state(fn (array $attributes) => [
            'estado' => EstadoEvento::Cancelado,
            'cancelado_en' => now(),
        ]);
    }
}
