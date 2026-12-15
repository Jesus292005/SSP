@props(['titulo', 'ancho' => 'normal'])

{{-- Layout sin sesión y sin menú (FR-050, FR-053): logotipos, nombre del programa y contenido centrado. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo }} · Explorando, creando e innovando</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-fondo font-sans text-texto antialiased">
    <x-avisos-breves />
    <x-aviso-modo-demo />
    <main class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
        <div class="flex flex-col items-center text-center">
            <x-logotipos />
            <p class="mt-4 text-lg font-bold text-verde-fiad">Explorando, creando e innovando</p>
            <p class="text-sm text-texto-secundario">FIAD · UABC</p>
        </div>
        <div @class(['mt-8 w-full', 'max-w-md' => $ancho === 'normal', 'max-w-6xl' => $ancho === 'amplio'])>
            {{ $slot }}
        </div>
    </main>
</body>
</html>
