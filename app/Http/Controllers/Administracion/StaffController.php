<?php

namespace App\Http\Controllers\Administracion;

use App\Acciones\CancelarInvitacion;
use App\Acciones\InvitarStaff;
use App\Acciones\ReenviarInvitacion;
use App\Enums\EstadoCuentaStaff;
use App\Enums\Rol;
use App\Enums\TipoAviso;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administracion\InvitarStaffRequest;
use App\Models\Suplencia;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\ViewErrorBag;

/**
 * Sección "Staff" de la administradora (003). La ruta exige el Gate acceder-como-rol con el
 * rol administradora y cada acción, su método de StaffPolicy (contracts/rutas.md).
 */
class StaffController extends Controller
{
    public function index(Request $request): View
    {
        // El orden de los estados sale de EstadoCuentaStaff::orden(); el de los apellidos, de la
        // intercalación de MySQL, que ya ordena bien la ñ y los acentos (FR-011).
        $estadosEnOrden = collect(EstadoCuentaStaff::cases())
            ->sortBy(fn (EstadoCuentaStaff $estado): int => $estado->orden())
            ->map(fn (EstadoCuentaStaff $estado): string => $estado->value)
            ->values()
            ->all();

        $cuentas = User::query()
            ->where('rol', Rol::Staff)
            ->with('invitacionVigente')
            ->orderByRaw('FIELD(estado_staff, '.implode(', ', array_fill(0, count($estadosEnOrden), '?')).')', $estadosEnOrden)
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->orderBy('nombre')
            ->get();

        $suplencias = Suplencia::query()
            ->programadasOVigentes()
            ->with('user')
            ->orderBy('inicio')
            ->get();

        return view('administracion.staff.index', [
            'suplencias' => $suplencias,
            'cuentas' => $cuentas,
            'abrirInvitar' => $this->debeAbrirInvitar($request),
        ]);
    }

    public function invitar(InvitarStaffRequest $request, InvitarStaff $invitarStaff): RedirectResponse
    {
        /** @var User $administradora */
        $administradora = $request->user();
        /** @var array{nombre: string, apellido_paterno: string, apellido_materno: string|null, email: string} $datos */
        $datos = $request->safe()->only(['nombre', 'apellido_paterno', 'apellido_materno', 'email']);

        $invitarStaff->ejecutar($administradora, $datos);

        return redirect()->route('administracion.staff')->with('aviso', [
            'tipo' => TipoAviso::Exito->value,
            'titulo' => 'Invitación enviada',
            'texto' => 'Le enviamos un correo para que active su cuenta.',
        ]);
    }

    public function reenviarInvitacion(Request $request, User $cuenta, ReenviarInvitacion $reenviarInvitacion): RedirectResponse
    {
        /** @var User $administradora */
        $administradora = $request->user();

        $reenviarInvitacion->ejecutar($administradora, $cuenta);

        return back()->with('aviso', [
            'tipo' => TipoAviso::Exito->value,
            'titulo' => 'Invitación reenviada',
            'texto' => 'El enlace anterior ya no sirve.',
        ]);
    }

    public function cancelarInvitacion(Request $request, User $cuenta, CancelarInvitacion $cancelarInvitacion): RedirectResponse
    {
        /** @var User $administradora */
        $administradora = $request->user();

        $cancelarInvitacion->ejecutar($administradora, $cuenta);

        return redirect()->route('administracion.staff')->with('aviso', [
            'tipo' => TipoAviso::Exito->value,
            'titulo' => 'Invitación cancelada',
            'texto' => 'Su enlace ya no sirve. Puedes volver a invitar ese correo.',
        ]);
    }

    /**
     * La ventana "Invitar staff" se vuelve a abrir sola si hubo errores o si falló el correo
     * (research §6). Se decide aquí para que la vista no tenga lógica.
     */
    private function debeAbrirInvitar(Request $request): bool
    {
        $errores = $request->session()->get('errors');
        $conErrores = $errores instanceof ViewErrorBag && $errores->getBag('invitar')->isNotEmpty();

        return $conErrores || $request->session()->get('abrir_invitar') === true;
    }
}
