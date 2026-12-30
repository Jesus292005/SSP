<?php

namespace App\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\Component;

/**
 * Campo de formulario con su etiqueta, ayuda y error (FR-023, FR-057).
 *
 * Conserva el valor anterior con old() y conecta el error al campo con aria-invalid y
 * aria-describedby, para que los lectores de pantalla lo anuncien.
 *
 * La 002 agrega `autocompletar` (atributo autocomplete, para que el celular ofrezca el teclado
 * y el gestor de contraseñas correctos) y el slot opcional `junto_a_etiqueta`, que se pinta a
 * la derecha de la etiqueta (por ejemplo, "¿Olvidaste tu contraseña?"). También agrega `bolsa`,
 * para dos formularios de la misma página con un campo del mismo nombre (por ejemplo,
 * "contrasena_actual" en "Mi cuenta"): lee el error de esa bolsa y la agrega al id.
 *
 * La 007 agrega `tipo="textarea"`, para textos de varias líneas, y `ejemplo` (atributo placeholder).
 */
class Campo extends Component
{
    public string $id;

    public ?string $error;

    public ?string $valorActual;

    public function __construct(
        public string $nombre,
        public string $etiqueta,
        public string $tipo = 'text',
        public ?string $valor = null,
        public ?string $ayuda = null,
        public bool $requerido = false,
        public ?string $autocompletar = null,
        public string $bolsa = 'default',
        public ?string $ejemplo = null,
    ) {
        // "datos[nombre]" se valida y se recupera con old() como "datos.nombre".
        $clave = str_replace(['[', ']'], ['.', ''], $nombre);

        $prefijo = $bolsa === 'default' ? 'campo-' : 'campo-'.Str::slug($bolsa).'-';
        $this->id = $prefijo.Str::slug(str_replace('.', '-', $clave));
        $this->error = $this->primerError($clave);
        $this->valorActual = $tipo === 'password' ? null : old($clave, $valor);
    }

    public function render(): View|Closure|string
    {
        return view('components.campo');
    }

    /**
     * Ids de los textos que describen el campo (ayuda y error), para aria-describedby.
     */
    public function describidoPor(): ?string
    {
        $ids = array_filter([
            $this->ayuda !== null ? "{$this->id}-ayuda" : null,
            $this->error !== null ? "{$this->id}-error" : null,
        ]);

        return $ids === [] ? null : implode(' ', $ids);
    }

    private function primerError(string $clave): ?string
    {
        $errores = view()->shared('errors');

        if (! $errores instanceof ViewErrorBag) {
            return null;
        }

        return $errores->getBag($this->bolsa)->first($clave) ?: null;
    }
}
