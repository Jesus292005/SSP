<?php

namespace App\Mail;

use App\Models\Evento;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Correo 4: nuevo evento (docs/correos.md; 007, contracts/correos.md). Lo reciben los padres con el
 * correo verificado y los avisos activados. Copia los textos del evento al crearse, porque se envía
 * en segundo plano (App\Jobs\EnviarCorreoACuentas).
 */
class NuevoEvento extends Mailable
{
    public string $nombre;

    public string $fecha;

    public string $horario;

    public string $lugar;

    public ?string $tematica;

    public ?string $queLlevar;

    public string $enlace;

    public string $enlaceDeAvisos;

    public function __construct(Evento $evento, public int $lugaresDisponibles)
    {
        $this->nombre = $evento->nombre;
        $this->fecha = $evento->fechaParaMostrar();
        $this->horario = $evento->horarioParaMostrar();
        $this->lugar = $evento->lugarParaMostrar();
        $this->tematica = $evento->tematica;
        $this->queLlevar = $evento->que_llevar;
        // La lista, hasta que la 008 cree el detalle del evento para padres (S-08).
        $this->enlace = route('familias.eventos');
        $this->enlaceDeAvisos = route('familias.mi-cuenta');
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Nuevo evento: '.$this->nombre);
    }

    public function content(): Content
    {
        return new Content(view: 'correos.nuevo-evento');
    }
}
