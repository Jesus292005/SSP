<?php

namespace App\Acciones;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Guarda nombre, apellidos, teléfono y correo de la cuenta propia (002; research §13). La usan
 * "Corregir mi correo" (solo el correo) y "Mi cuenta" (todos los datos).
 */
class ActualizarDatosDeContacto
{
    /**
     * Campos que se registran por nombre en "cuenta.editada". El correo nunca va ahí: su
     * cambio se registra aparte.
     */
    private const CAMPOS_EDITABLES = ['nombre', 'apellido_paterno', 'apellido_materno', 'telefono'];

    public function __construct(private readonly RegistrarEnAuditoria $registrarEnAuditoria) {}

    /**
     * En una transacción guarda los cambios y registra "cuenta.editada" con los nombres de los
     * campos que cambiaron, sin valores. Si cambia el correo:
     *
     * - Una cuenta verificada conserva el suyo y guarda el nuevo como pendiente (FR-026a). Se
     *   registra "correo.cambio_solicitado".
     * - Una cuenta sin verificar no tiene uno anterior que conservar: se reemplaza (FR-026d). Se
     *   registra "correo.cambiado".
     *
     * Después envía el correo 1 a la nueva dirección.
     *
     * @param  array{nombre?: string, apellido_paterno?: string, apellido_materno?: string|null, telefono?: string, email?: string}  $datos
     * @return bool Si se pidió otro correo.
     */
    public function ejecutar(User $cuenta, array $datos): bool
    {
        $correoNuevo = isset($datos['email']) && $datos['email'] !== $cuenta->email ? $datos['email'] : null;
        $quedaPendiente = $correoNuevo !== null && $cuenta->hasVerifiedEmail();
        unset($datos['email']);

        DB::transaction(function () use ($cuenta, $datos, $correoNuevo, $quedaPendiente): void {
            $cuenta->fill($datos);

            $camposEditados = array_values(array_filter(
                self::CAMPOS_EDITABLES,
                fn (string $campo): bool => $cuenta->isDirty($campo),
            ));

            if ($correoNuevo !== null) {
                $cuenta->forceFill([$quedaPendiente ? 'correo_pendiente' : 'email' => $correoNuevo]);
            }

            $cuenta->save();

            if ($camposEditados !== []) {
                $this->registrarEnAuditoria->ejecutar(
                    'cuenta.editada',
                    $cuenta,
                    array_fill_keys($camposEditados, null),
                    $cuenta,
                );
            }

            if ($correoNuevo !== null) {
                $accion = $quedaPendiente ? 'correo.cambio_solicitado' : 'correo.cambiado';
                $this->registrarEnAuditoria->ejecutar($accion, $cuenta, [], $cuenta);
            }
        });

        if ($quedaPendiente) {
            $cuenta->enviarVerificacionDelCorreoPendiente();
        } elseif ($correoNuevo !== null) {
            $cuenta->sendEmailVerificationNotification();
        }

        return $correoNuevo !== null;
    }
}
