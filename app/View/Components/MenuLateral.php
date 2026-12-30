<?php

namespace App\View\Components;

use App\Models\User;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\View\Component;

/**
 * Menú lateral común a los tres roles (FR-013, FR-016, FR-017).
 *
 * Lee las opciones de config/menu.php y deja solo las del rol efectivo de la persona (003). Filtrar es
 * solo presentación: cada ruta tiene además su propia autorización (FR-019).
 */
class MenuLateral extends Component
{
    /**
     * Opciones visibles para el rol, listas para pintar.
     *
     * @var list<array{texto: string, icono: string, url: string, actual: bool, indicador: bool}>
     */
    public array $opciones;

    public function __construct(public User $usuario, Request $peticion)
    {
        $this->opciones = $this->opcionesDelRol($peticion);
    }

    public function render(): View|Closure|string
    {
        return view('components.menu-lateral');
    }

    /**
     * @return list<array{texto: string, icono: string, url: string, actual: bool, indicador: bool}>
     */
    private function opcionesDelRol(Request $peticion): array
    {
        /** @var list<array{texto: string, icono: string, ruta: string, roles: list<string>, indicador?: class-string}> $configuradas */
        $configuradas = config('menu.opciones', []);
        $rol = $this->usuario->rolEfectivo()->value;

        $visibles = array_filter($configuradas, fn (array $opcion): bool => in_array($rol, $opcion['roles'], true));

        return array_values(array_map(fn (array $opcion): array => [
            'texto' => $opcion['texto'],
            'icono' => $opcion['icono'],
            'url' => route($opcion['ruta']),
            // También en sus subpáginas: "Eventos" sigue marcada en "administracion.eventos.editar" (007).
            'actual' => $peticion->routeIs($opcion['ruta'], $opcion['ruta'].'.*'),
            'indicador' => $this->debeMostrarIndicador($opcion['indicador'] ?? null),
        ], $visibles));
    }

    /**
     * El indicador (punto verde) lo decide una clase invocable que declara cada
     * funcionalidad; la 001 no tiene ninguno.
     *
     * @param  class-string|null  $clase
     */
    private function debeMostrarIndicador(?string $clase): bool
    {
        if ($clase === null) {
            return false;
        }

        return (bool) app($clase)($this->usuario);
    }
}
