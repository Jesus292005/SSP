<?php

namespace App\Acciones;

use App\Excepciones\AuditoriaNoRegistrada;
use App\Models\ConDatosPersonales;
use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Throwable;

/**
 * Única forma de escribir en la bitácora de auditoría (FR-032 a FR-035).
 * Ver specs/001-base-del-proyecto/contracts/auditoria.md.
 *
 * Quien la llama envuelve su operación y esta acción en la misma DB::transaction,
 * para que si la auditoría falla no quede ningún cambio sin registro.
 */
class RegistrarEnAuditoria
{
    private const FORMATO_ACCION = '/^[a-z_]+\.[a-z_]+$/';

    /**
     * Registra una acción en la auditoría.
     *
     * @param  string  $accion  Formato entidad.accion en español (p. ej. "menor.consultado").
     * @param  Model|null  $entidad  Modelo afectado; de él salen entidad_tipo, entidad_id y los casts cifrados.
     * @param  array<string, mixed>  $campos  Campos modificados o datos de contexto (p. ej. ['origen' => 'modo_demo']).
     * @param  User|null  $usuario  Quién actúa; si es nulo se usa el usuario con sesión (o ninguno).
     *
     * @throws InvalidArgumentException si $accion no cumple el formato (error de programación).
     * @throws AuditoriaNoRegistrada si el registro no se pudo guardar.
     */
    public function ejecutar(string $accion, ?Model $entidad = null, array $campos = [], ?User $usuario = null): RegistroAuditoria
    {
        if (preg_match(self::FORMATO_ACCION, $accion) !== 1) {
            throw new InvalidArgumentException('La acción de auditoría debe tener el formato entidad.accion.');
        }

        $usuario ??= $this->usuarioConSesion();

        try {
            return RegistroAuditoria::create([
                'user_id' => $usuario?->getKey(),
                'rol_efectivo' => $usuario?->rolEfectivo()->value,
                'accion' => $accion,
                'entidad_tipo' => $entidad !== null ? class_basename($entidad) : null,
                'entidad_id' => $entidad?->getKey(),
                'campos' => $campos === [] ? null : $this->ocultarValores($campos, $entidad),
                'ip' => $this->ipDeLaPeticion(),
            ]);
        } catch (Throwable $error) {
            throw new AuditoriaNoRegistrada($error);
        }
    }

    /**
     * Los campos con cast cifrado (FR-034) y los que el modelo declara como personales (016, FR-019)
     * se guardan solo con su nombre: el valor nunca llega a la tabla de auditoría.
     *
     * @param  array<string, mixed>  $campos
     * @return array<string, mixed>
     */
    private function ocultarValores(array $campos, ?Model $entidad): array
    {
        if ($entidad === null) {
            return $campos;
        }

        $casts = $entidad->getCasts();
        $personales = $entidad instanceof ConDatosPersonales ? $entidad->camposPersonales() : [];

        foreach (array_keys($campos) as $nombre) {
            $cast = $casts[$nombre] ?? null;

            $esCifrado = is_string($cast) && (str_starts_with($cast, 'encrypted') || str_contains($cast, 'AsEncrypted'));

            if ($esCifrado || in_array($nombre, $personales, true)) {
                $campos[$nombre] = null;
            }
        }

        return $campos;
    }

    private function usuarioConSesion(): ?User
    {
        $usuario = Auth::user();

        return $usuario instanceof User ? $usuario : null;
    }

    /**
     * En consola (comandos artisan) no hay una persona conectada, así que la IP queda nula.
     */
    private function ipDeLaPeticion(): ?string
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return null;
        }

        return request()->ip();
    }
}
