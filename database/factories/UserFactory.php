<?php

namespace Database\Factories;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Usuarios simulados con nombres en español y correos de dominios de ejemplo.
 *
 * Se usa el idioma es_ES porque FakerPHP no trae es_MX (con es_MX regresa al inglés sin avisar).
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Contraseña compartida por los usuarios generados, para no calcular el hash cada vez.
     */
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake('es_ES')->firstName(),
            'apellido_paterno' => fake('es_ES')->lastName(),
            'apellido_materno' => fake('es_ES')->lastName(),
            'rol' => Rol::Padre,
            'telefono' => '646'.fake()->numerify('#######'),
            'recibe_avisos' => true,
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function administradora(): static
    {
        return $this->state(fn (array $attributes) => ['rol' => Rol::Administradora]);
    }

    public function staff(): static
    {
        return $this->state(fn (array $attributes) => ['rol' => Rol::Staff]);
    }

    public function padre(): static
    {
        return $this->state(fn (array $attributes) => ['rol' => Rol::Padre]);
    }

    public function sinApellidoMaterno(): static
    {
        return $this->state(fn (array $attributes) => ['apellido_materno' => null]);
    }

    /**
     * Cuenta sin contraseña, como la de la administradora recién creada (002).
     */
    public function sinContrasena(): static
    {
        return $this->state(fn (array $attributes) => ['password' => null]);
    }

    /**
     * Padre que desactivó los avisos de nuevos eventos (002).
     */
    public function sinAvisos(): static
    {
        return $this->state(fn (array $attributes) => ['recibe_avisos' => false]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => ['email_verified_at' => null]);
    }
}
