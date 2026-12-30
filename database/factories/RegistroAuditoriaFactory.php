<?php

namespace Database\Factories;

use App\Enums\RolEfectivo;
use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * Registros de auditoría para las pruebas y el modo demo. La aplicación los crea solo con
 * App\Acciones\RegistrarEnAuditoria. Por defecto, un inicio de sesión sin cuenta.
 *
 * @extends Factory<RegistroAuditoria>
 */
class RegistroAuditoriaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'rol_efectivo' => null,
            'accion' => 'sesion.fallida',
            'entidad_tipo' => null,
            'entidad_id' => null,
            'campos' => null,
            'ip' => '203.0.113.7',
        ];
    }

    public function de(User $usuario, ?RolEfectivo $rol = null): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $usuario->id,
            'rol_efectivo' => ($rol ?? RolEfectivo::desde($usuario->rol))->value,
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $campos
     */
    public function accion(string $accion, ?Model $entidad = null, ?array $campos = null): static
    {
        return $this->state(fn (array $attributes) => [
            'accion' => $accion,
            'entidad_tipo' => $entidad !== null ? class_basename($entidad) : null,
            'entidad_id' => $entidad?->getKey(),
            'campos' => $campos,
        ]);
    }
}
