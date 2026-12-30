<?php

namespace App\Acciones;

use App\Enums\AccionAuditada;
use App\Enums\ElementoAuditado;
use App\Models\RegistroAuditoria;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * Convierte registros de auditoría en textos en español para la pantalla (016, FR-004 a FR-010).
 *
 * Los nombres se buscan en bloque: el número de consultas no depende de cuántos registros haya.
 *
 * @phpstan-type CampoDescrito array{etiqueta: string, valor?: string, antes?: string, despues?: string}
 * @phpstan-type RegistroDescrito array{id: int, fecha: string, persona: string, rol: string|null, accion: string, elemento: string|null, enlaceDelElemento: array{texto: string, parametros: array{elemento: string, elemento_id: int}}|null, campos: list<CampoDescrito>, ip: string|null}
 */
class DescribirRegistrosDeAuditoria
{
    private const CAMPOS_CON_FECHA = ['fecha', 'inicio', 'fin', 'expira_en'];

    private const SIN_VALOR = 'El valor no se guarda por privacidad.';

    public function __construct(private readonly NombrarElementosAuditados $nombrarElementos) {}

    /**
     * @param  Collection<int, RegistroAuditoria>  $registros
     * @return list<RegistroDescrito>
     */
    public function ejecutar(Collection $registros): array
    {
        $registros->loadMissing('usuario');
        $nombres = $this->nombrarElementos->ejecutar($this->identificadores($registros));

        return array_values($registros->map(fn (RegistroAuditoria $registro): array => [
            'id' => $registro->id,
            'fecha' => $this->fecha($registro->created_at, conHora: true),
            'persona' => $this->persona($registro),
            'rol' => $registro->rol_efectivo === null ? null : $this->valorFijo('rol', $registro->rol_efectivo),
            'accion' => AccionAuditada::tryFrom($registro->accion)?->etiqueta() ?? $registro->accion,
            'elemento' => $this->elemento($registro, $nombres),
            'enlaceDelElemento' => $this->enlaceDelElemento($registro),
            'campos' => $this->campos($registro, $nombres),
            'ip' => $registro->ip,
        ])->all());
    }

    /**
     * Elementos afectados y personas mencionadas en `campos.user_id`.
     *
     * @param  Collection<int, RegistroAuditoria>  $registros
     * @return array<string, list<int>>
     */
    private function identificadores(Collection $registros): array
    {
        $identificadores = [];

        foreach ($registros as $registro) {
            $tipo = ElementoAuditado::tryFrom((string) $registro->entidad_tipo);

            if ($tipo !== null && $registro->entidad_id !== null) {
                $identificadores[$tipo->value][] = $registro->entidad_id;
            }

            if (is_int($registro->campos['user_id'] ?? null)) {
                $identificadores[ElementoAuditado::Cuenta->value][] = $registro->campos['user_id'];
            }
        }

        return $identificadores;
    }

    /**
     * Sin cuenta, el rol y la IP distinguen una cuenta eliminada, un intento sin cuenta y al propio
     * sistema (research §3).
     */
    private function persona(RegistroAuditoria $registro): string
    {
        return match (true) {
            $registro->usuario !== null => $registro->usuario->nombreCompleto(),
            $registro->rol_efectivo !== null => ElementoAuditado::Cuenta->textoSiNoExiste(),
            $registro->ip !== null => 'Sin cuenta',
            default => 'Sistema',
        };
    }

    /**
     * @param  array<string, array<int, string>>  $nombres
     */
    private function elemento(RegistroAuditoria $registro, array $nombres): ?string
    {
        if ($registro->entidad_tipo === null) {
            return null;
        }

        $tipo = ElementoAuditado::tryFrom($registro->entidad_tipo);

        return $tipo === null
            ? $registro->entidad_tipo.' '.$registro->entidad_id
            : $nombres[$tipo->value][$registro->entidad_id] ?? $tipo->textoSiNoExiste();
    }

    /**
     * @return array{texto: string, parametros: array{elemento: string, elemento_id: int}}|null
     */
    private function enlaceDelElemento(RegistroAuditoria $registro): ?array
    {
        $tipo = ElementoAuditado::tryFrom((string) $registro->entidad_tipo);

        return $tipo === null || $registro->entidad_id === null ? null : [
            'texto' => 'Ver todo lo de '.$tipo->conDemostrativo(),
            'parametros' => ['elemento' => $tipo->value, 'elemento_id' => $registro->entidad_id],
        ];
    }

    /**
     * @param  array<string, array<int, string>>  $nombres
     * @return list<CampoDescrito>
     */
    private function campos(RegistroAuditoria $registro, array $nombres): array
    {
        $etiquetas = (array) trans('auditoria.campos');
        $textoVacio = ElementoAuditado::tryFrom((string) $registro->entidad_tipo)?->guardaValores() === true
            ? 'Vacío'
            : self::SIN_VALOR;
        $campos = [];

        foreach ($registro->campos ?? [] as $campo => $valor) {
            $etiqueta = ['etiqueta' => (string) ($etiquetas[$campo] ?? $campo)];

            $campos[] = match (true) {
                $campo === 'user_id' && is_int($valor) => [
                    ...$etiqueta,
                    'valor' => $nombres[ElementoAuditado::Cuenta->value][$valor] ?? ElementoAuditado::Cuenta->textoSiNoExiste(),
                ],
                is_array($valor) && array_key_exists('antes', $valor) && array_key_exists('despues', $valor) => [
                    ...$etiqueta,
                    'antes' => $this->texto($campo, $valor['antes'], $textoVacio),
                    'despues' => $this->texto($campo, $valor['despues'], $textoVacio),
                ],
                default => [...$etiqueta, 'valor' => $this->texto($campo, $valor, $textoVacio)],
            };
        }

        return $campos;
    }

    private function texto(string $campo, mixed $valor, string $textoVacio): string
    {
        return match (true) {
            $valor === null => $textoVacio,
            is_bool($valor) => $valor ? 'Sí' : 'No',
            is_array($valor) => (string) json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            in_array($campo, self::CAMPOS_CON_FECHA, true) => $this->fecha(Carbon::parse((string) $valor), conHora: strlen((string) $valor) > 10),
            default => $this->valorFijo($campo, (string) $valor),
        };
    }

    private function valorFijo(string $campo, string $valor): string
    {
        // Se busca en el arreglo y no con trans("…{$valor}"): un texto escrito por una persona puede traer puntos.
        $valores = (array) trans('auditoria.valores');

        return (string) ($valores[$campo][$valor] ?? $valor);
    }

    private function fecha(CarbonInterface $fecha, bool $conHora): string
    {
        return str_replace('.', '', $fecha->translatedFormat($conHora ? 'j M Y, H:i' : 'j M Y'));
    }
}
