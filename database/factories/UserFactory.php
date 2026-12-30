<?php

namespace Database\Factories;

use App\Enums\EstadoCuentaStaff;
use App\Enums\MetodoActivacion;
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

    /**
     * Staff con la cuenta activa, como si hubiera aceptado su invitación con contraseña (003).
     */
    public function staff(): static
    {
        return $this->state(fn (array $attributes) => [
            'rol' => Rol::Staff,
            'estado_staff' => EstadoCuentaStaff::Activa,
            'activada_en' => now(),
            'metodo_activacion' => MetodoActivacion::Contrasena,
        ]);
    }

    /**
     * Staff con la invitación sin aceptar: sin contraseña, sin correo verificado y sin activar (003).
     * La invitación se crea aparte con InvitacionStaffFactory.
     */
    public function invitado(): static
    {
        return $this->staff()->state(fn (array $attributes) => [
            'estado_staff' => EstadoCuentaStaff::InvitacionEnviada,
            'activada_en' => null,
            'metodo_activacion' => null,
            'email_verified_at' => null,
            'password' => null,
        ]);
    }

    /**
     * Staff desactivado: conserva su contraseña y su activación (003).
     */
    public function desactivado(): static
    {
        return $this->staff()->state(fn (array $attributes) => [
            'estado_staff' => EstadoCuentaStaff::Desactivada,
            'desactivada_en' => now(),
        ]);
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
     * Cuenta vinculada a Google que conserva su contraseña (004).
     */
    public function conGoogle(?string $googleId = null): static
    {
        return $this->state(fn (array $attributes) => ['google_id' => $googleId ?? fake()->unique()->numerify('#####################')]);
    }

    /**
     * Cuenta que solo entra con Google (004).
     */
    public function soloGoogle(?string $googleId = null): static
    {
        return $this->conGoogle($googleId)->sinContrasena();
    }

    /**
     * Padre que desactivó los avisos de nuevos eventos (002).
     */
    public function sinAvisos(): static
    {
        return $this->state(fn (array $attributes) => ['recibe_avisos' => false]);
    }

    /**
     * Padre que pidió cambiar su correo y no ha verificado el nuevo (002, issue #11).
     */
    public function conCorreoPendiente(string $correo = 'pendiente@example.com'): static
    {
        return $this->state(fn (array $attributes) => ['correo_pendiente' => $correo]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => ['email_verified_at' => null]);
    }
}
