<?php

namespace App\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\Component;

/**
 * Lista desplegable con etiqueta y error, con el mismo aspecto que <x-campo> (016, research §8).
 *
 * Las opciones son `valor => texto`; un arreglo dentro de otro pinta un grupo: `['Staff' => [3 => 'Ana']]`.
 */
class Seleccion extends Component
{
    public string $id;

    public ?string $error;

    public ?string $valorActual;

    /**
     * @param  array<int|string, string|array<int|string, string>>  $opciones
     * @param  string|null  $vacia  Texto de la opción sin valor; si es nulo, no aparece.
     */
    public function __construct(
        public string $nombre,
        public string $etiqueta,
        public array $opciones,
        ?string $valor = null,
        public ?string $vacia = null,
    ) {
        $this->id = 'campo-'.Str::slug($nombre);
        $this->valorActual = old($nombre, $valor);

        $errores = view()->shared('errors');
        $this->error = $errores instanceof ViewErrorBag ? ($errores->first($nombre) ?: null) : null;
    }

    public function render(): View|Closure|string
    {
        return view('components.seleccion');
    }

    public function esLaElegida(int|string $valor): bool
    {
        return $this->valorActual === (string) $valor;
    }
}
