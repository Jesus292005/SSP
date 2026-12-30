<?php

namespace App\Mail;

use App\Models\Evento;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Correo 8: cambio en el evento (docs/correos.md; 007, contracts/correos.md). Una versión para los
 * padres inscritos, que explica cómo desconfirmar, y otra para el staff asignado.
 */
class CambioEnElEvento extends Mailable
{
    public string $nombre;

    public string $enlace;

    /**
     * @param  list<array{dato: string, antes: string, despues: string}>  $cambios  Fecha, horario y lugar que cambiaron, ya en texto.
     */
    public function __construct(Evento $evento, public array $cambios, public bool $paraStaff)
    {
        $this->nombre = $evento->nombre;
        $this->enlace = $paraStaff ? route('staff.inicio') : route('familias.eventos');
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Cambio en el '.$this->nombre);
    }

    public function content(): Content
    {
        return new Content(view: 'correos.cambio-en-el-evento');
    }
}
