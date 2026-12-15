@php
    // Títulos de cada grupo del selector (presentación).
    $titulos = ['administradora' => 'Administradora', 'staff' => 'Staff', 'padre' => 'Padres'];
    $hayUsuarios = collect($grupos)->flatten()->isNotEmpty();
@endphp

{{-- Selector "Entrar como…" (FR-040). Sin datos de menores: solo nombre y rol. --}}
<x-layouts.publico titulo="Entrar como…">
    <div class="text-left">
        <h1 class="text-xl font-bold text-texto">Entrar como…</h1>
        <p class="mt-1 text-sm text-texto-secundario">Elige con qué usuario simulado quieres entrar. No se pide contraseña.</p>

        @if (! $hayUsuarios)
            <x-estado-vacio
                class="mt-6"
                icono="personas"
                titulo="Todavía no hay usuarios de prueba"
                texto="Ejecuta ./vendor/bin/sail artisan demo:preparar para crear el escenario y vuelve a esta página."
            />
        @else
            @foreach ($grupos as $rol => $usuarios)
                @continue($usuarios->isEmpty())
                <section class="mt-6" aria-labelledby="grupo-{{ $rol }}">
                    <h2 id="grupo-{{ $rol }}" class="text-sm font-semibold tracking-wide text-texto-secundario uppercase">{{ $titulos[$rol] }}</h2>
                    <ul class="mt-2 divide-y divide-borde overflow-hidden rounded-2xl border border-borde bg-white">
                        @foreach ($usuarios as $usuario)
                            <li class="flex items-center gap-3 px-4 py-2">
                                <x-avatar :usuario="$usuario" />
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-texto">{{ $usuario->nombreCompleto() }}</p>
                                    <p class="text-xs text-texto-secundario">{{ $usuario->rol->descripcion() }}</p>
                                </div>
                                <form method="POST" action="{{ route('demo.entrar') }}">
                                    @csrf
                                    <input type="hidden" name="user_id" value="{{ $usuario->id }}">
                                    <x-boton variante="secundario" aria-label="Entrar como {{ $usuario->nombreCompleto() }}">Entrar</x-boton>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        @endif
    </div>
</x-layouts.publico>
