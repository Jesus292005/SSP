<?php

namespace App\Mail;

use App\Models\Evento;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Correo 9: asignación a un evento (docs/correos.md; 007, contracts/correos.md). Lo recibe el staff
 * con la cuenta activa al abrir inscripciones o, con el evento ya abierto, al agregarlo.
 */
class AsignacionAUnEvento extends Mailable
{
    public string $nombre;

    public string $fecha;

    public string $horario;

    public string $lugar;

    public string $enlace;

    public function __construct(Evento $evento)
    {
        $this->nombre = $evento->nombre;
        $this->fecha = $evento->fechaParaMostrar();
        $this->horario = $evento->horarioParaMostrar();
        $this->lugar = $evento->lugarParaMostrar();
        $this->enlace = route('staff.inicio');
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Te asignaron al '.$this->nombre);
    }

    public function content(): Content
    {
        return new Content(view: 'correos.asignacion-a-un-evento');
    }
}
