<?php

namespace App\Mail;

use App\Models\Evento;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Correo 6: evento cancelado (docs/correos.md; 007, contracts/correos.md). Lo reciben los padres con
 * hijos confirmados o en lista de espera y el staff asignado con la cuenta activa.
 */
class EventoCancelado extends Mailable
{
    public string $nombre;

    public string $fecha;

    public ?string $mensaje;

    public function __construct(Evento $evento)
    {
        $this->nombre = $evento->nombre;
        $this->fecha = $evento->fechaParaMostrar();
        $this->mensaje = $evento->mensaje_cancelacion;
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Se canceló el '.$this->nombre);
    }

    public function content(): Content
    {
        return new Content(view: 'correos.evento-cancelado');
    }
}
