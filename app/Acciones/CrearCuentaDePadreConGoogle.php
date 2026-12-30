<?php

namespace App\Acciones;

use App\Enums\Rol;
use App\Google\CuentaDeGoogle;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Crea la cuenta de un padre desde "Completa tus datos" e inicia su sesión (004, historia 2;
 * research §7). Sin contraseña, con el correo verificado por Google y sin el correo 1: por eso no
 * dispara Registered.
 */
class CrearCuentaDePadreConGoogle
{
    public function __construct(private readonly RegistrarEnAuditoria $registrarEnAuditoria) {}

    /**
     * @param  CuentaDeGoogle  $google  Siempre de la sesión, nunca del formulario.
     * @param  array{nombre: string, apellido_paterno: string, apellido_materno?: string|null, telefono: string}  $datos
     *
     * @throws UniqueConstraintViolationException si el correo o la cuenta de Google ya se registraron.
     */
    public function ejecutar(CuentaDeGoogle $google, array $datos, Session $sesion): User
    {
        $cuenta = DB::transaction(function () use ($google, $datos): User {
            $cuenta = new User([
                'nombre' => $datos['nombre'],
                'apellido_paterno' => $datos['apellido_paterno'],
                'apellido_materno' => $datos['apellido_materno'] ?? null,
                'telefono' => $datos['telefono'],
                'email' => $google->correo,
                'rol' => Rol::Padre,
                'recibe_avisos' => true,
            ]);
            $cuenta->forceFill(['google_id' => $google->id, 'email_verified_at' => now()])->save();

            $this->registrarEnAuditoria->ejecutar('cuenta.creada', $cuenta, ['rol' => Rol::Padre->value, 'origen' => 'google'], $cuenta);
            $this->registrarEnAuditoria->ejecutar('google.vinculado', $cuenta, [], $cuenta);
            $this->registrarEnAuditoria->ejecutar('sesion.iniciada', null, ['origen' => 'registro'], $cuenta);

            return $cuenta;
        });

        Auth::guard('web')->login($cuenta);
        $sesion->regenerate();

        return $cuenta;
    }
}
