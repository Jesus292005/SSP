<?php

namespace App\Google;

use Illuminate\Support\Str;

/**
 * Lo único que se usa de la respuesta de Google (004, FR-002). Los tokens y la foto se descartan.
 */
final readonly class CuentaDeGoogle
{
    public string $correo;

    public function __construct(
        public string $id,
        string $correo,
        public bool $correoVerificado,
        public string $nombre = '',
        public string $apellidos = '',
    ) {
        // Igual que NormalizaContacto, para compararlo con el correo guardado.
        $this->correo = Str::lower(trim($correo));
    }
}
