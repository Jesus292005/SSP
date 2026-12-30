<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Envía el mismo correo a varias cuentas, uno por persona, sin hacer esperar a quien hizo el cambio
 * (007, FR-030; research §1).
 *
 * Usa la conexión config('mail.cola'), no QUEUE_CONNECTION. El correo lleva solo textos del evento,
 * copiados al guardar, y el trabajo lleva los identificadores de las cuentas, sin direcciones. Si un
 * envío falla se registra sin la dirección (bootstrap/app.php) y sigue con la cuenta siguiente.
 */
class EnviarCorreoACuentas implements ShouldQueue
{
    use Queueable;

    /**
     * Repetir el trabajo duplicaría los correos que sí salieron.
     */
    public int $tries = 1;

    /**
     * @param  list<int>  $cuentas  Identificadores de las cuentas.
     */
    public function __construct(public Mailable $correo, public array $cuentas) {}

    /**
     * Despacha el envío cuando la transacción termina bien. Si se revierte, no sale ningún correo.
     *
     * @param  list<int>  $cuentas
     */
    public static function despuesDeGuardar(Mailable $correo, array $cuentas): void
    {
        if ($cuentas === []) {
            return;
        }

        DB::afterCommit(function () use ($correo, $cuentas): void {
            self::dispatch($correo, $cuentas)->onConnection(config('mail.cola'));
        });
    }

    public function handle(): void
    {
        $direcciones = User::query()->whereKey($this->cuentas)->orderBy('id')->pluck('email');

        foreach ($direcciones as $direccion) {
            try {
                // Copia: Mail::to() agrega el destinatario al correo y se acumularían.
                Mail::to($direccion)->send(clone $this->correo);
            } catch (TransportExceptionInterface $error) {
                report($error);
            }
        }
    }
}
