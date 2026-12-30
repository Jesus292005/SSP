<?php

namespace App\Acciones;

use App\Enums\GrupoDeAcciones;
use App\Models\RegistroAuditoria;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

/**
 * Página de registros de auditoría, del más reciente al más antiguo, con los filtros ya validados
 * (016, FR-004 y FR-011 a FR-016). Consultarla no deja registro (FR-017).
 *
 * @phpstan-type FiltrosDeAuditoria array{persona?: string, accion?: string, desde?: string, hasta?: string, elemento?: string, elemento_id?: string}
 */
class ConsultarAuditoria
{
    public const PERSONA_ELIMINADA = 'eliminada';

    public const SIN_CUENTA = 'sin_cuenta';

    public const PREFIJO_DE_GRUPO = 'grupo:';

    private const POR_PAGINA = 25;

    /**
     * @param  FiltrosDeAuditoria  $filtros
     * @return LengthAwarePaginator<int, RegistroAuditoria>
     */
    public function ejecutar(array $filtros): LengthAwarePaginator
    {
        $consulta = RegistroAuditoria::query();

        $this->filtrarPorPersona($consulta, $filtros['persona'] ?? null);
        $this->filtrarPorAccion($consulta, $filtros['accion'] ?? null);

        if (isset($filtros['desde'])) {
            $consulta->where('created_at', '>=', Carbon::parse($filtros['desde'])->startOfDay());
        }

        if (isset($filtros['hasta'])) {
            // Menor que el día siguiente: incluye todo el último día.
            $consulta->where('created_at', '<', Carbon::parse($filtros['hasta'])->startOfDay()->addDay());
        }

        if (isset($filtros['elemento'], $filtros['elemento_id'])) {
            $consulta->where('entidad_tipo', $filtros['elemento'])->where('entidad_id', (int) $filtros['elemento_id']);
        }

        // Los registros solo se insertan: el orden por id es el de la fecha y ya está indexado.
        return $consulta->orderByDesc('id')->paginate(self::POR_PAGINA)->appends($filtros);
    }

    /**
     * @param  Builder<RegistroAuditoria>  $consulta
     */
    private function filtrarPorPersona(Builder $consulta, ?string $persona): void
    {
        match ($persona) {
            null => null,
            self::PERSONA_ELIMINADA => $consulta->whereNull('user_id')->whereNotNull('rol_efectivo'),
            self::SIN_CUENTA => $consulta->whereNull('user_id')->whereNull('rol_efectivo'),
            default => $consulta->where('user_id', (int) $persona),
        };
    }

    /**
     * @param  Builder<RegistroAuditoria>  $consulta
     */
    private function filtrarPorAccion(Builder $consulta, ?string $accion): void
    {
        if ($accion === null) {
            return;
        }

        if (str_starts_with($accion, self::PREFIJO_DE_GRUPO)) {
            $grupo = GrupoDeAcciones::from(substr($accion, strlen(self::PREFIJO_DE_GRUPO)));
            $consulta->whereIn('accion', $grupo->acciones());

            return;
        }

        $consulta->where('accion', $accion);
    }
}
