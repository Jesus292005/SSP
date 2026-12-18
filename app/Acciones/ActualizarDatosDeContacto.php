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
     * cambio se registra aparte como "correo.cambiado".
     */
    private const CAMPOS_EDITABLES = ['nombre', 'apellido_paterno', 'apellido_materno', 'telefono'];

    public function __construct(private readonly RegistrarEnAuditoria $registrarEnAuditoria) {}

    /**
     * En una transacción guarda los cambios; si cambió el correo, lo deja sin verificar.
     * Registra "cuenta.editada" con los nombres de los campos que cambiaron (sin valores) y
     * "correo.cambiado" sin valores. Después envía el correo 1 a la nueva dirección.
     *
     * @param  array{nombre?: string, apellido_paterno?: string, apellido_materno?: string|null, telefono?: string, email?: string}  $datos
     * @return bool Si cambió el correo.
     */
    public function ejecutar(User $cuenta, array $datos): bool
    {
        $cambioElCorreo = DB::transaction(function () use ($cuenta, $datos): bool {
            $cuenta->fill($datos);

            $camposEditados = array_values(array_filter(
                self::CAMPOS_EDITABLES,
                fn (string $campo): bool => $cuenta->isDirty($campo),
            ));
            $cambioElCorreo = $cuenta->isDirty('email');

            if ($cambioElCorreo) {
                $cuenta->email_verified_at = null;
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

            if ($cambioElCorreo) {
                $this->registrarEnAuditoria->ejecutar('correo.cambiado', $cuenta, [], $cuenta);
            }

            return $cambioElCorreo;
        });

        if ($cambioElCorreo) {
            $cuenta->sendEmailVerificationNotification();
        }

        return $cambioElCorreo;
    }
}
