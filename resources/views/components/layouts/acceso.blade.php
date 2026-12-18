@props(['titulo'])

{{--
    Layout de las pantallas de acceso sin sesión (002, FR-037; research §14).
    Escritorio: panel verde a la izquierda con los logotipos y el nombre del programa, y el
    contenido a la derecha (admin/01, padres/P01, P02 y P03). Celular: franja verde arriba
    con lo mismo y el contenido debajo (admin/M01, staff/MS00 y padres/MP02).
--}}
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
    <div class="flex min-h-screen flex-col lg:flex-row" data-layout="acceso">
        <header class="bg-verde-fiad px-6 py-6 text-white lg:flex lg:w-1/3 lg:flex-col lg:px-16 lg:py-16">
            <x-logotipos />
            <div class="mt-4 lg:mt-auto lg:mb-auto">
                <p class="text-xs font-semibold tracking-widest text-menu-texto-tenue uppercase">FIAD · UABC Ensenada</p>
                <p class="mt-2 text-2xl leading-tight font-bold lg:text-5xl">Explorando, creando e innovando en la FIAD</p>
                <p class="mt-3 text-sm text-white/90 lg:text-base">Talleres mensuales para niñas y niños en la Facultad de Ingeniería, Arquitectura y Diseño.</p>
            </div>
        </header>
        <main class="flex flex-1 justify-center px-6 py-8 lg:items-center lg:px-16">
            <div class="w-full max-w-md">
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
