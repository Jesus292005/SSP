<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Correo 3: invitación de staff (docs/correos.md; contracts/correos.md). Se envía de forma
 * síncrona dentro de la transacción de InvitarStaff y ReenviarInvitacion (research §6).
 *
 * El enlace va firmado y solo lleva el token: nunca el correo ni el nombre (FR-035).
 */
class InvitacionDeStaff extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  string  $expiraEn  Fecha y hora de vencimiento, ya en texto ("25 dic 2026, 18:40").
     */
    public function __construct(
        public string $nombreDeQuienInvita,
        public string $nombre,
        public string $enlace,
        public string $expiraEn,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Te invitaron como staff del programa');
    }

    public function content(): Content
    {
        return new Content(view: 'correos.invitacion-staff');
    }
}
