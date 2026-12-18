<?php

namespace App\Acciones;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Crea la cuenta de un padre desde "Crea tu cuenta" e inicia su sesión (002, historia 2;
 * FR-012 a FR-017; contracts/auditoria.md).
 */
class CrearCuentaDePadre
{
    public function __construct(private readonly RegistrarEnAuditoria $registrarEnAuditoria) {}

    /**
     * La cuenta, el inicio de sesión y sus dos registros de auditoría van juntos: si la
     * auditoría falla, la transacción se revierte, se cierra la sesión y se lanza
     * AuditoriaNoRegistrada. Después de la transacción se regenera la sesión y se dispara
     * Registered, que envía el correo 1; si el envío falla, la excepción llega al controlador
     * y la cuenta ya quedó creada.
     *
     * @param  array{nombre: string, apellido_paterno: string, apellido_materno?: string|null, email: string, telefono: string, password: string}  $datos
     */
    public function ejecutar(array $datos, Session $sesion): User
    {
        try {
            $cuenta = DB::transaction(function () use ($datos): User {
                $cuenta = User::create([
                    'nombre' => $datos['nombre'],
                    'apellido_paterno' => $datos['apellido_paterno'],
                    'apellido_materno' => $datos['apellido_materno'] ?? null,
                    'email' => $datos['email'],
                    'telefono' => $datos['telefono'],
                    'password' => $datos['password'],
                    'rol' => Rol::Padre,
                    'recibe_avisos' => true,
                ]);

                Auth::guard('web')->login($cuenta);

                $this->registrarEnAuditoria->ejecutar('cuenta.creada', $cuenta, ['rol' => Rol::Padre->value], $cuenta);
                $this->registrarEnAuditoria->ejecutar('sesion.iniciada', null, ['origen' => 'registro'], $cuenta);

                return $cuenta;
            });
        } catch (Throwable $error) {
            Auth::guard('web')->logout();

            throw $error;
        }

        $sesion->regenerate();

        event(new Registered($cuenta));

        return $cuenta;
    }
}
