<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Correo 10: nombramiento como suplente (docs/correos.md; contracts/correos.md). Se envía de forma
 * síncrona dentro de la transacción de DarPermisosDeAdministradora (research §6).
 */
class NombramientoDeSuplente extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  string  $inicio  Inicio del periodo, ya en texto ("12 ago 2026, 18:40").
     * @param  string  $fin  Fin del periodo, ya en texto.
     */
    public function __construct(
        public string $nombreDeQuienNombra,
        public string $nombre,
        public string $inicio,
        public string $fin,
        public string $enlace,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Tienes permisos de administradora');
    }

    public function content(): Content
    {
        return new Content(view: 'correos.nombramiento-suplente');
    }
}
