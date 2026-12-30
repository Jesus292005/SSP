<?php

namespace App\View\Components;

use App\Enums\EstadoCuentaStaff;
use App\Models\User;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\Component;

/**
 * Casillas "Staff asignado" (007, FR-017; diseños admin/05 y M05). Las usan el formulario del evento y
 * "Asignar staff".
 *
 * Si el formulario regresó con errores se respeta lo que la persona marcó, aunque haya desmarcado a
 * todas: el navegador no envía las casillas vacías y old() por sí solo volvería a marcarlas.
 */
class CasillasDeStaff extends Component
{
    /**
     * @var list<array{id: int, nombre: string, marcada: bool, invitada: bool}>
     */
    public array $opciones;

    public ?string $error;

    /**
     * @param  Collection<int, User>  $staff
     * @param  list<int>  $asignadas
     */
    public function __construct(Collection $staff, array $asignadas, Request $peticion)
    {
        $marcadas = $peticion->session()->hasOldInput()
            ? array_map(intval(...), array_filter((array) old('staff', []), is_scalar(...)))
            : $asignadas;

        $this->opciones = $staff->map(fn (User $cuenta): array => [
            'id' => $cuenta->id,
            'nombre' => $cuenta->nombreCompleto(),
            'marcada' => in_array($cuenta->id, $marcadas, true),
            'invitada' => $cuenta->estado_staff === EstadoCuentaStaff::InvitacionEnviada,
        ])->values()->all();

        $errores = view()->shared('errors');
        $this->error = $errores instanceof ViewErrorBag ? ($errores->first('staff') ?: $errores->first('staff.*') ?: null) : null;
    }

    public function render(): View|Closure|string
    {
        return view('components.casillas-de-staff');
    }
}
