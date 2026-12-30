<?php

use App\Jobs\EnviarCorreoACuentas;
use App\Mail\EventoCancelado;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\RawMessage;

// Correos a muchas cuentas en segundo plano (007, FR-030; research §1).

beforeEach(fn () => $this->correo = new EventoCancelado(Evento::factory()->cancelado()->create()));

it('envía un correo por cuenta, sin mostrar las demás direcciones', function () {
    Mail::fake();
    $cuentas = User::factory()->count(3)->create();

    (new EnviarCorreoACuentas($this->correo, $cuentas->modelKeys()))->handle();

    Mail::assertSentCount(3);
    foreach ($cuentas as $cuenta) {
        Mail::assertSent(EventoCancelado::class, fn (EventoCancelado $correo) => $correo->hasTo($cuenta->email) && count($correo->to) === 1);
    }
});

it('sigue con las demás cuentas si un envío falla y no registra la dirección', function () {
    Exceptions::fake();
    $cuentas = User::factory()->count(3)->create();
    $transporte = new class($cuentas[1]->email) implements TransportInterface
    {
        /** @var list<string> */
        public array $enviados = [];

        public function __construct(private string $direccionQueFalla) {}

        public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
        {
            $direccion = $message->getTo()[0]->getAddress();

            if ($direccion === $this->direccionQueFalla) {
                throw new TransportException('Rechazado: '.$direccion);
            }

            $this->enviados[] = $direccion;

            return null;
        }

        public function __toString(): string
        {
            return 'prueba';
        }
    };
    Mail::mailer()->setSymfonyTransport($transporte);

    (new EnviarCorreoACuentas($this->correo, $cuentas->modelKeys()))->handle();

    expect($transporte->enviados)->toBe([$cuentas[0]->email, $cuentas[2]->email]);
    Exceptions::assertReported(TransportException::class);
});

it('despacha a la conexión de los correos solo cuando la transacción termina bien', function () {
    Queue::fake();
    config(['mail.cola' => 'background']);

    DB::transaction(function () {
        EnviarCorreoACuentas::despuesDeGuardar($this->correo, [1]);
        Queue::assertNothingPushed();
    });

    Queue::assertPushed(EnviarCorreoACuentas::class, fn (EnviarCorreoACuentas $trabajo) => $trabajo->connection === 'background' && $trabajo->tries === 1);
});

it('no envía nada si la transacción se revierte ni si no hay cuentas', function () {
    Queue::fake();

    try {
        DB::transaction(function () {
            EnviarCorreoACuentas::despuesDeGuardar($this->correo, [1]);
            throw new RuntimeException;
        });
    } catch (RuntimeException) {
        // Se esperaba.
    }
    EnviarCorreoACuentas::despuesDeGuardar($this->correo, []);

    Queue::assertNothingPushed();
});
