<?php

namespace App\Acciones;

use App\Enums\Rol;
use App\Excepciones\AdministradoraYaExiste;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Crea la única cuenta de administradora al instalar el sistema (002, historia 5; research §11).
 */
class CrearCuentaDeAdministradora
{
    public function __construct(private readonly RegistrarEnAuditoria $registrarEnAuditoria) {}

    /**
     * Crea la cuenta verificada y sin contraseña, y registra "cuenta.creada" sin usuario
     * (se ejecuta desde la consola). Después envía el correo 2 para que ella cree su
     * contraseña; si el envío falla, la excepción llega al comando y la cuenta ya quedó creada.
     *
     * @param  array{nombre: string, apellido_paterno: string, apellido_materno?: string|null, email: string}  $datos
     *
     * @throws AdministradoraYaExiste
     * @throws TransportExceptionInterface Si el correo 2 no se pudo enviar.
     */
    public function ejecutar(array $datos): User
    {
        $cuenta = DB::transaction(function () use ($datos): User {
            if (User::query()->where('rol', Rol::Administradora)->lockForUpdate()->exists()) {
                throw new AdministradoraYaExiste;
            }

            $cuenta = new User([
                'nombre' => $datos['nombre'],
                'apellido_paterno' => $datos['apellido_paterno'],
                'apellido_materno' => $datos['apellido_materno'] ?? null,
                'email' => $datos['email'],
                'rol' => Rol::Administradora,
                'password' => null,
            ]);
            $cuenta->email_verified_at = now();
            $cuenta->save();

            $this->registrarEnAuditoria->ejecutar('cuenta.creada', $cuenta, ['rol' => Rol::Administradora->value]);

            return $cuenta;
        });

        Password::broker()->sendResetLink(['email' => $cuenta->email]);

        return $cuenta;
    }
}
