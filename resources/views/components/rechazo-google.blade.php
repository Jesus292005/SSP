{{--
    Por qué no se pudo continuar con Google (004, research §9). Es fijo, no un aviso breve: la
    persona necesita tiempo para leerlo y a veces un enlace. Lee el valor flash rechazo_google.
--}}
@php
    $motivo = \App\Enums\MotivoDeRechazoConGoogle::tryFrom((string) session('rechazo_google'));
@endphp

@if ($motivo !== null)
    <div role="alert" {{ $attributes->class('flex gap-3 rounded-lg bg-advertencia-suave p-4 text-sm text-advertencia-oscuro') }}>
        <x-icono nombre="alerta" class="mt-0.5 size-5 shrink-0" />
        <p>
            {{ $motivo->mensaje() }}
            @if ($motivo === \App\Enums\MotivoDeRechazoConGoogle::SinCuenta)
                Si eres madre, padre o tutor, <a href="{{ route('registro') }}" class="font-semibold underline underline-offset-2">crea tu cuenta</a>. Si eres staff, espera la invitación de la administradora.
            @endif
        </p>
    </div>
@endif
