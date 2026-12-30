<?php

namespace Database\Factories;

use App\Models\InvitacionStaff;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Invitaciones de staff para las pruebas. Por defecto, vigente y para una cuenta invitada.
 *
 * @extends Factory<InvitacionStaff>
 */
class InvitacionStaffFactory extends Factory
{
    /**
     * Token conocido, para que las pruebas armen el enlace. Con varias invitaciones en una prueba,
     * pasa otro token con conToken().
     */
    public const TOKEN = 'token-de-prueba-de-la-invitacion-de-staff-0000000000000000000000';

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->invitado(),
            'token_hash' => InvitacionStaff::huella(self::TOKEN),
            'expira_en' => now()->addDays(7),
            'usada_en' => null,
            'enviada_por' => User::factory()->administradora(),
        ];
    }

    public function conToken(string $token): static
    {
        return $this->state(fn (array $attributes) => ['token_hash' => InvitacionStaff::huella($token)]);
    }

    public function vencida(): static
    {
        return $this->state(fn (array $attributes) => ['expira_en' => now()->subMinute()]);
    }

    public function usada(): static
    {
        return $this->state(fn (array $attributes) => ['usada_en' => now()]);
    }
}
