<?php

namespace App\Acciones;

use App\Enums\EstadoCuentaStaff;
use App\Mail\NombramientoDeSuplente;
use App\Models\Suplencia;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Nombra suplente a una persona de staff activa por un periodo (003, historia 5; FR-016 a FR-021).
 *
 * Con la fila de la cuenta bloqueada vuelve a revisar que siga activa y que el periodo no se cruce
 * con otra suplencia programada o vigente de la misma persona (research §7). El correo 10 se envía
 * al final, dentro de la transacción: si falla, no queda la suplencia (research §6).
 */
class DarPermisosDeAdministradora
{
    public function __construct(private RegistrarEnAuditoria $registrarEnAuditoria) {}

    public function ejecutar(User $administradora, User $cuenta, CarbonInterface $inicio, CarbonInterface $fin): Suplencia
    {
        return DB::transaction(function () use ($administradora, $cuenta, $inicio, $fin): Suplencia {
            $cuenta = User::query()->lockForUpdate()->findOrFail($cuenta->id);

            if ($cuenta->estado_staff !== EstadoCuentaStaff::Activa) {
                throw new AuthorizationException;
            }

            $seCruza = $cuenta->suplencias()
                ->programadasOVigentes()
                ->where('inicio', '<', $fin)
                ->where('fin', '>', $inicio)
                ->exists();

            if ($seCruza) {
                throw ValidationException::withMessages(['inicio' => __('validation.custom.inicio.cruce')]);
            }

            $suplencia = Suplencia::create([
                'user_id' => $cuenta->id,
                'inicio' => $inicio,
                'fin' => $fin,
                'otorgada_por' => $administradora->id,
            ]);

            $this->registrarEnAuditoria->ejecutar('suplencia.otorgada', $suplencia, [
                'user_id' => $cuenta->id,
                'inicio' => $suplencia->inicio->format('Y-m-d H:i:s'),
                'fin' => $suplencia->fin->format('Y-m-d H:i:s'),
            ], $administradora);

            Mail::to($cuenta->email)->send(new NombramientoDeSuplente(
                nombreDeQuienNombra: $administradora->nombreCompleto(),
                nombre: $cuenta->nombre,
                inicio: $suplencia->inicioParaMostrar(),
                fin: $suplencia->finParaMostrar(),
                enlace: route('login'),
            ));

            return $suplencia;
        });
    }
}
