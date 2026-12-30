<?php

namespace Database\Factories;

use App\Models\Suplencia;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Suplencias para las pruebas. Por defecto, vigente (desde hace una hora hasta dentro de un día).
 *
 * @extends Factory<Suplencia>
 */
class SuplenciaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->staff(),
            'inicio' => now()->subHour(),
            'fin' => now()->addDay(),
            'otorgada_por' => User::factory()->administradora(),
            'revocada_en' => null,
            'revocada_por' => null,
        ];
    }

    public function vigente(): static
    {
        return $this->state(fn (array $attributes) => ['inicio' => now()->subHour(), 'fin' => now()->addDay()]);
    }

    public function programada(): static
    {
        return $this->state(fn (array $attributes) => ['inicio' => now()->addDay(), 'fin' => now()->addDays(3)]);
    }

    public function vencida(): static
    {
        return $this->state(fn (array $attributes) => ['inicio' => now()->subDays(3), 'fin' => now()->subDay()]);
    }

    public function revocada(): static
    {
        return $this->state(fn (array $attributes) => [
            'revocada_en' => now(),
            'revocada_por' => $attributes['otorgada_por'],
        ]);
    }
}
