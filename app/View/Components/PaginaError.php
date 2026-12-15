<?php

namespace App\View\Components;

use App\Models\User;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Contenido común de las páginas de error (FR-049 a FR-052).
 *
 * Con "publica" (la 419 y la 500) nunca consulta la sesión ni la base de datos: siempre usa
 * el layout público y el enlace que se le indique. Sin ella (la 403 y la 404), usa el layout
 * con menú si hay una persona con sesión y la manda a su página inicial; si no, a la entrada.
 * Nunca recibe ni muestra el mensaje de la excepción.
 */
class PaginaError extends Component
{
    public ?User $usuario = null;

    public string $enlaceHref;

    public string $enlaceTexto;

    public function __construct(
        public string $titulo,
        public string $texto,
        public string $icono = 'alerta',
        public bool $publica = false,
        ?string $enlaceRuta = null,
        ?string $enlaceTexto = null,
    ) {
        if (! $publica) {
            $usuario = auth()->user();
            $this->usuario = $usuario instanceof User ? $usuario : null;
        }

        $ruta = $enlaceRuta ?? ($this->usuario !== null ? $this->usuario->rol->rutaInicio() : 'entrada');

        $this->enlaceHref = route($ruta);
        $this->enlaceTexto = $enlaceTexto ?? ($this->usuario !== null ? 'Volver al inicio' : 'Ir a la entrada');
    }

    public function render(): View|Closure|string
    {
        return view('components.pagina-error');
    }
}
