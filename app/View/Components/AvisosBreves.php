<?php

namespace App\View\Components;

use App\Enums\TipoAviso;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Avisos breves (FR-025): los deja el servidor en la sesión flash "aviso" o se pasan en
 * la prop "avisos"; también llegan desde el navegador con el evento "aviso".
 * Cada uno se quita solo a los 5 segundos y ninguno toma el foco.
 */
class AvisosBreves extends Component
{
    public const DURACION_MS = 5000;

    public int $duracion = self::DURACION_MS;

    /**
     * @var list<array{tipo: TipoAviso, titulo: string, texto: string}>
     */
    public array $lista;

    /**
     * @param  list<array{tipo: string, titulo: string, texto?: string}>  $avisos
     */
    public function __construct(array $avisos = [])
    {
        $flash = session('aviso');
        $todos = is_array($flash) ? [$flash, ...$avisos] : $avisos;

        $this->lista = array_values(array_filter(array_map($this->normalizar(...), $todos)));
    }

    public function render(): View|Closure|string
    {
        return view('components.avisos-breves');
    }

    /**
     * Estilos de cada tipo para los avisos que se agregan desde el navegador.
     *
     * @return array<string, array{circulo: string, borde: string}>
     */
    public function estilosPorTipo(): array
    {
        $estilos = [];

        foreach (TipoAviso::cases() as $tipo) {
            $estilos[$tipo->value] = ['circulo' => $tipo->clases(), 'borde' => $tipo->borde()];
        }

        return $estilos;
    }

    /**
     * Un aviso con un tipo desconocido se descarta en lugar de romper la página.
     *
     * @param  array<string, mixed>  $aviso
     * @return array{tipo: TipoAviso, titulo: string, texto: string}|null
     */
    private function normalizar(array $aviso): ?array
    {
        $tipo = TipoAviso::tryFrom((string) ($aviso['tipo'] ?? ''));

        if ($tipo === null) {
            return null;
        }

        return [
            'tipo' => $tipo,
            'titulo' => (string) ($aviso['titulo'] ?? ''),
            'texto' => (string) ($aviso['texto'] ?? ''),
        ];
    }
}
