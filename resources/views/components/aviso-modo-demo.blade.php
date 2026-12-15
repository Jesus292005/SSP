{{-- Franja "Modo demo" (FR-041). No pinta nada si el modo demo está inactivo. La 002 la incluye en iniciar sesión. --}}
@if (\App\Demo\ModoDemo::estaActivo())
    <div class="bg-advertencia-suave text-advertencia-oscuro" data-aviso-modo-demo>
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-center gap-x-3 gap-y-1 px-4 py-2 text-sm">
            <span class="font-semibold">Modo demo</span>
            <span>Datos simulados.</span>
            <a href="{{ route('demo.selector') }}" class="inline-flex min-h-11 items-center font-semibold underline underline-offset-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-advertencia-oscuro">Entrar como…</a>
        </div>
    </div>
@endif
