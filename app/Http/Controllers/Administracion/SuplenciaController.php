<?php

namespace App\Http\Controllers\Administracion;

use App\Acciones\DarPermisosDeAdministradora;
use App\Acciones\QuitarSuplencia;
use App\Enums\TipoAviso;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administracion\DarPermisosDeAdministradoraRequest;
use App\Models\Suplencia;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Suplencias (003, historia 5; contracts/rutas.md). Las rutas exigen StaffPolicy::darPermisosDeAdministradora
 * o SuplenciaPolicy::quitar, además del Gate acceder-como-rol.
 */
class SuplenciaController extends Controller
{
    public function crear(User $cuenta): View
    {
        return view('administracion.staff.dar-permisos', ['cuenta' => $cuenta]);
    }

    public function guardar(DarPermisosDeAdministradoraRequest $request, User $cuenta, DarPermisosDeAdministradora $darPermisos): RedirectResponse
    {
        /** @var User $administradora */
        $administradora = $request->user();

        $darPermisos->ejecutar(
            $administradora,
            $cuenta,
            Carbon::parse($request->string('inicio')->toString()),
            Carbon::parse($request->string('fin')->toString()),
        );

        return redirect()->route('administracion.staff')->with('aviso', [
            'tipo' => TipoAviso::Exito->value,
            'titulo' => 'Permisos de administradora otorgados',
            'texto' => 'Le enviamos un correo a '.$cuenta->nombre.' con el periodo.',
        ]);
    }

    public function quitar(Request $request, Suplencia $suplencia, QuitarSuplencia $quitarSuplencia): RedirectResponse
    {
        /** @var User $administradora */
        $administradora = $request->user();

        $quitarSuplencia->ejecutar($administradora, $suplencia);

        return back()->with('aviso', [
            'tipo' => TipoAviso::Exito->value,
            'titulo' => 'Permisos de administradora quitados',
            'texto' => 'Los pierde desde ahora.',
        ]);
    }
}
