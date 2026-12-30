<?php

namespace App\Http\Controllers\Administracion;

use App\Acciones\ConsultarAuditoria;
use App\Acciones\DescribirRegistrosDeAuditoria;
use App\Acciones\NombrarElementosAuditados;
use App\Enums\AccionAuditada;
use App\Enums\ElementoAuditado;
use App\Enums\GrupoDeAcciones;
use App\Enums\Rol;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administracion\ConsultarAuditoriaRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;

/**
 * "Auditoría" (016; contracts/rutas.md). Solo lectura y solo para la administradora.
 */
class AuditoriaController extends Controller
{
    public function __invoke(
        ConsultarAuditoriaRequest $request,
        ConsultarAuditoria $consultarAuditoria,
        DescribirRegistrosDeAuditoria $describirRegistros,
        NombrarElementosAuditados $nombrarElementos,
    ): View {
        $filtros = $request->filtros();
        $pagina = $consultarAuditoria->ejecutar($filtros);

        return view('administracion.auditoria.index', [
            'pagina' => $pagina,
            'registros' => $describirRegistros->ejecutar(new Collection($pagina->items())),
            'filtros' => $filtros,
            'personas' => $this->personas(),
            'acciones' => $this->acciones(),
            'elemento' => isset($filtros['elemento'], $filtros['elemento_id'])
                ? $this->nombreDelElemento($nombrarElementos, ElementoAuditado::from($filtros['elemento']), (int) $filtros['elemento_id'])
                : null,
        ]);
    }

    /**
     * Cuentas agrupadas por rol y los registros sin cuenta (FR-012).
     *
     * @return array<string, array<int|string, string>>
     */
    private function personas(): array
    {
        $cuentas = User::query()
            ->orderBy('nombre')->orderBy('apellido_paterno')->orderBy('id')
            ->get(['id', 'nombre', 'apellido_paterno', 'apellido_materno', 'rol']);

        $deRol = fn (Rol $rol): array => $cuentas
            ->filter(fn (User $cuenta): bool => $cuenta->rol === $rol)
            ->mapWithKeys(fn (User $cuenta): array => [$cuenta->id => $cuenta->nombreCompleto()])
            ->all();

        return array_filter([
            'Administradora' => $deRol(Rol::Administradora),
            'Staff' => $deRol(Rol::Staff),
            'Padres' => $deRol(Rol::Padre),
            'Sin una cuenta actual' => [
                ConsultarAuditoria::PERSONA_ELIMINADA => 'Cuenta eliminada',
                ConsultarAuditoria::SIN_CUENTA => 'Sin cuenta',
            ],
        ]);
    }

    /**
     * Cada grupo empieza con la opción de elegirlo completo.
     *
     * @return array<string, array<string, string>>
     */
    private function acciones(): array
    {
        $opciones = [];

        foreach (GrupoDeAcciones::cases() as $grupo) {
            $opciones[$grupo->etiqueta()] = [
                ConsultarAuditoria::PREFIJO_DE_GRUPO.$grupo->value => $grupo->etiqueta().': todas',
                ...array_column(array_map(
                    fn (AccionAuditada $accion): array => [$accion->value, $accion->etiqueta()],
                    $grupo->acciones(),
                ), 1, 0),
            ];
        }

        return $opciones;
    }

    private function nombreDelElemento(NombrarElementosAuditados $nombrarElementos, ElementoAuditado $tipo, int $id): string
    {
        return $nombrarElementos->ejecutar([$tipo->value => [$id]])[$tipo->value][$id] ?? $tipo->textoSiNoExiste();
    }
}
