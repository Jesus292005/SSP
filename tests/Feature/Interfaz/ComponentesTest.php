<?php

use App\Enums\MotivoDeRechazoConGoogle;
use App\Enums\OrigenConGoogle;
use App\Enums\TipoAviso;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

// Componentes comunes (FR-022 a FR-030). Los comportamientos de JavaScript se prueban por
// su HTML y atributos (constitución v1.4.0); su interacción se revisa a mano con los pasos
// J4 a J9 de quickstart.md.

const TEXTO_PELIGROSO = '<script>alert("x")</script>';

/**
 * Comparte una bolsa de errores de validación con las vistas, como lo hace el middleware.
 *
 * @param  array<string, string>  $errores
 */
function compartirErrores(array $errores): void
{
    view()->share('errors', (new ViewErrorBag)->put('default', new MessageBag($errores)));
}

it('imprime escapado el texto de todos los componentes', function (string $plantilla) {
    compartirErrores([]);

    $html = Blade::render($plantilla, ['peligroso' => TEXTO_PELIGROSO]);

    expect($html)->not->toContain('<script>alert')
        ->toContain('&lt;script&gt;');
})->with([
    'campo' => ['<x-campo nombre="correo" :etiqueta="$peligroso" :valor="$peligroso" :ayuda="$peligroso" />'],
    'lista desplegable' => ['<x-seleccion nombre="opcion" :etiqueta="$peligroso" :opciones="[$peligroso => [\'1\' => $peligroso]]" :vacia="$peligroso" />'],
    'confirmación' => ['<x-confirmacion id="c" :titulo="$peligroso" :texto="$peligroso" accion="/x" :boton="$peligroso" />'],
    'etiqueta de estado' => ['<x-etiqueta-estado color="verde">{{ $peligroso }}</x-etiqueta-estado>'],
    'estado vacío' => ['<x-estado-vacio :titulo="$peligroso" :texto="$peligroso" />'],
    'botón' => ['<x-boton>{{ $peligroso }}</x-boton>'],
    'avisos breves' => ['<x-avisos-breves :avisos="[[\'tipo\' => \'exito\', \'titulo\' => $peligroso, \'texto\' => $peligroso]]" />'],
]);

it('conecta el campo con su etiqueta, su error y el valor anterior', function () {
    compartirErrores(['correo' => 'Escribe un correo válido.']);
    session()->flashInput(['correo' => 'anterior@example.com']);
    request()->setLaravelSession(session()->driver());

    $html = Blade::render('<x-campo nombre="correo" etiqueta="Correo" tipo="email" requerido />');

    expect($html)
        ->toContain('<label for="campo-correo"')
        ->toContain('id="campo-correo"')
        ->toContain('name="correo"')
        ->toContain('type="email"')
        ->toContain('value="anterior@example.com"')
        ->toContain('aria-invalid="true"')
        ->toContain('aria-describedby="campo-correo-error"')
        ->toContain('id="campo-correo-error"')
        ->toContain('Escribe un correo válido.')
        ->toContain('required');
});

it('no marca el campo como inválido si no tiene error', function () {
    compartirErrores([]);

    $html = Blade::render('<x-campo nombre="nombre" etiqueta="Nombre" valor="Ana" ayuda="Como aparece en tu identificación." />');

    expect($html)
        ->not->toContain('aria-invalid')
        ->toContain('value="Ana"')
        ->toContain('aria-describedby="campo-nombre-ayuda"');
});

it('agrega autocomplete y el contenido junto a la etiqueta solo cuando se piden (002)', function () {
    compartirErrores([]);

    $conExtras = Blade::render(<<<'BLADE'
        <x-campo nombre="password" etiqueta="Contraseña" tipo="password" autocompletar="current-password">
            <x-slot:junto_a_etiqueta><a href="/recuperar">¿Olvidaste tu contraseña?</a></x-slot:junto_a_etiqueta>
        </x-campo>
        BLADE);
    $sinExtras = Blade::render('<x-campo nombre="nombre" etiqueta="Nombre" />');

    expect($conExtras)
        ->toContain('autocomplete="current-password"')
        ->toContain('<a href="/recuperar">¿Olvidaste tu contraseña?</a>')
        ->and($sinExtras)
        ->not->toContain('autocomplete=')
        ->not->toContain('recuperar');
});

it('lee el error de su bolsa y la agrega al id, para repetir un campo en la misma página (002)', function () {
    $bolsas = new ViewErrorBag;
    $bolsas->put('default', new MessageBag(['contrasena_actual' => 'Error del primer formulario.']));
    $bolsas->put('cambiarContrasena', new MessageBag(['contrasena_actual' => 'Error del segundo formulario.']));
    view()->share('errors', $bolsas);

    $primero = Blade::render('<x-campo nombre="contrasena_actual" etiqueta="Contraseña actual" tipo="password" />');
    $segundo = Blade::render('<x-campo nombre="contrasena_actual" etiqueta="Contraseña actual" tipo="password" bolsa="cambiarContrasena" />');

    expect($primero)->toContain('id="campo-contrasena-actual"')
        ->toContain('Error del primer formulario.')
        ->not->toContain('Error del segundo formulario.')
        ->and($segundo)->toContain('id="campo-cambiarcontrasena-contrasena-actual"')
        ->toContain('Error del segundo formulario.')
        ->not->toContain('Error del primer formulario.');
});

it('pinta el ícono de flecha a la izquierda (002)', function () {
    expect(Blade::render('<x-icono nombre="flecha-izquierda" />'))->toContain('M19 12H5');
});

it('pinta el ícono de triángulo de alerta (003)', function () {
    expect(Blade::render('<x-icono nombre="triangulo-alerta" />'))->toContain('M12 9v4');
});

it('pinta un campo de varias líneas con su texto de muestra, valor escapado y error (007)', function () {
    compartirErrores(['tematica' => 'Es muy largo.']);

    $html = Blade::render('<x-campo nombre="tematica" etiqueta="Temática" tipo="textarea" ejemplo="Describe la temática." :valor="$valor" />', ['valor' => "Uno\n".TEXTO_PELIGROSO]);

    expect($html)->toContain('<textarea')
        ->toContain('placeholder="Describe la temática."')
        ->toContain(">Uno\n&lt;script&gt;")
        ->toContain('aria-invalid="true"')
        ->toContain('aria-describedby="campo-tematica-error"')
        ->not->toContain('<input');
});

it('pinta la fecha de un evento con el mes corto y la fecha completa para lectores de pantalla (007)', function () {
    $html = Blade::render('<x-fecha-de-evento :fecha="$fecha" tono="fuerte" />', ['fecha' => Carbon::parse('2026-09-25')]);

    expect($html)->toContain('datetime="2026-09-25"')
        ->toMatch('/>sept?</')
        ->toContain('viernes 25 de septiembre de 2026')
        ->toContain('bg-verde-fiad');
});

it('arma el menú de acciones con su etiqueta, su estado y cierre con Escape o clic fuera (007)', function () {
    $html = Blade::render('<x-menu-de-acciones id="menu-1" etiqueta="Más opciones"><a href="/x">Editar</a></x-menu-de-acciones>');

    expect($html)->toContain('aria-controls="menu-1"')
        ->toContain('id="menu-1"')
        ->toContain('x-bind:aria-expanded="abierto.toString()"')
        ->toContain('aria-label="Más opciones"')
        ->toContain('x-on:keydown.escape="cerrar()"')
        ->toContain('x-on:click.outside="abierto = false"')
        ->toContain('<a href="/x">Editar</a>');
});

it('pinta los íconos de la 007', function (string $icono, string $trazo) {
    expect(Blade::render("<x-icono nombre=\"{$icono}\" />"))->toContain($trazo);
})->with([['mas', 'M12 5v14'], ['puntos', 'cx="19"'], ['candado', 'M7 11V7']]);

it('arma la confirmación como diálogo con CSRF, método y botón rojo si es destructiva', function () {
    $html = Blade::render('<x-confirmacion id="desactivar" titulo="¿Desactivar la cuenta?" texto="Podrás reactivarla." accion="/cuentas/1" metodo="DELETE" boton="Desactivar" destructiva />');

    expect($html)
        ->toContain('role="dialog"')
        ->toContain('aria-modal="true"')
        ->toContain('aria-labelledby="desactivar-titulo"')
        ->toContain('id="desactivar-titulo"')
        ->toContain('name="_token"')
        ->toContain('name="_method" value="DELETE"')
        ->toContain('action="/cuentas/1"')
        ->toContain('bg-error');
});

it('usa el botón principal en una confirmación normal y sin _method con POST', function () {
    $html = Blade::render('<x-confirmacion id="comenzar" titulo="¿Comenzar el evento?" texto="…" accion="/eventos/1/comenzar" boton="Comenzar evento" />');

    expect($html)
        ->toContain('bg-verde-fiad')
        ->not->toContain('name="_method"');
});

it('cierra la confirmación con Escape, clic fuera o Cancelar sin enviar, centrada en escritorio y desde abajo en el celular', function () {
    $html = Blade::render('<x-confirmacion id="promover" titulo="¿Promover?" texto="…" accion="/x" boton="Promover" />');

    expect($html)
        ->toContain("x-on:abrir-confirmacion.window=\"if (\$event.detail === 'promover') abrir()\"")
        ->toContain('x-on:keydown.escape.window="cerrar()"')
        ->toMatch('/data-fondo-confirmacion[^>]*x-on:click="cerrar\(\)"|x-on:click="cerrar\(\)"[^>]*data-fondo-confirmacion/')
        ->toMatch('/<button type="button"[^>]*x-on:click="cerrar\(\)"[^>]*>\s*Cancelar/')
        // El foco vuelve al botón que la abrió.
        ->toContain('origen?.focus()')
        // Desde abajo en el celular, centrada en escritorio; la acción arriba de "Cancelar" en el celular.
        ->toContain('items-end')
        ->toContain('sm:items-center')
        ->toContain('flex-col')
        ->toContain('sm:flex-row-reverse');
});

it('pinta las cinco familias de color de estado', function (string $color, string $clase) {
    expect(Blade::render("<x-etiqueta-estado color=\"{$color}\">Estado</x-etiqueta-estado>"))
        ->toContain($clase)
        ->toContain('Estado');
})->with([
    'verde' => ['verde', 'bg-exito-suave'],
    'ámbar' => ['ambar', 'bg-advertencia-suave'],
    'rojo' => ['rojo', 'bg-error-suave'],
    'azul' => ['azul', 'bg-informativo-suave'],
    'gris' => ['gris', 'bg-neutro-suave'],
]);

it('pinta el aviso breve que deja el servidor, con su tipo y aria-live', function (TipoAviso $tipo) {
    session()->put('aviso', ['tipo' => $tipo->value, 'titulo' => 'Llegada registrada', 'texto' => 'A las 09:04']);

    $html = Blade::render('<x-avisos-breves />');

    expect($html)
        ->toContain('aria-live="polite"')
        ->toContain('role="status"')
        ->toContain('data-tipo="'.$tipo->value.'"')
        ->toContain($tipo->clases())
        ->toContain($tipo->borde())
        ->toContain('Llegada registrada')
        ->toContain('A las 09:04');
})->with(TipoAviso::cases());

it('pinta dos avisos en la misma página, cada uno por separado en la misma columna', function () {
    $html = Blade::render('<x-avisos-breves :avisos="$avisos" />', ['avisos' => [
        ['tipo' => 'exito', 'titulo' => 'Primero', 'texto' => 'Uno'],
        ['tipo' => 'advertencia', 'titulo' => 'Segundo', 'texto' => 'Dos'],
    ]]);

    // La plantilla de los avisos del navegador también lleva role="status"; se cuentan
    // solo los que pintó el servidor (los que ya traen su data-tipo).
    expect(preg_match_all('/role="status"\s+data-tipo="/', $html))->toBe(2)
        ->and($html)->toMatch('/data-contenedor-avisos[^>]*class="[^"]*flex-col/')
        ->toContain('Primero')
        ->toContain('Segundo')
        ->not->toContain('absolute');
});

it('quita cada aviso a los 5 segundos, arriba en el celular y sin tomar el foco', function () {
    $html = Blade::render('<x-avisos-breves :avisos="[[\'tipo\' => \'informativo\', \'titulo\' => \'Hola\', \'texto\' => \'\']]" />');

    expect($html)
        ->toContain('data-duracion="5000"')
        ->toContain('setTimeout(() => visible = false, 5000)')
        ->toContain('x-show="visible"')
        // Contenedor fijo arriba en el celular.
        ->toMatch('/data-contenedor-avisos[^>]*class="[^"]*fixed[^"]*top-4/')
        // Escucha avisos lanzados desde el navegador.
        ->toContain('x-on:aviso.window')
        // Ningún aviso pide el foco.
        ->not->toContain('autofocus')
        ->not->toContain('.focus()');
});

it('incluye los avisos breves en los dos layouts', function () {
    $this->get('/acceso')->assertSee('data-contenedor-avisos', false);
});

it('ofrece la página de componentes solo en local', function () {
    $this->get('/desarrollo/componentes')->assertNotFound();

    $this->arrancarCon('local', false);

    $this->get('/desarrollo/componentes')
        ->assertOk()
        ->assertSee('Componentes')
        ->assertSee('data-componente="estado-vacio"', false)
        ->assertSee('role="dialog"', false);
});

it('pinta "Continuar con Google" como formulario con CSRF, origen y logotipo local (004)', function () {
    $html = Blade::render('<x-boton-google accion="/x" :origen="$origen" ayuda="Usa tu cuenta" />', ['origen' => OrigenConGoogle::Registro]);

    expect($html)->toContain('method="POST"')
        ->toContain('name="_token"')
        ->toContain('name="origen" value="registro"')
        ->toContain('<svg')
        ->toContain('min-h-11')
        ->toContain('Usa tu cuenta')
        ->not->toContain('<img');

    config(['services.google.client_id' => null]);
    expect(trim(Blade::render('<x-boton-google accion="/x" />')))->toBe('');
});

it('explica cada rechazo de Google con un mensaje fijo (004)', function (MotivoDeRechazoConGoogle $motivo) {
    session()->now('rechazo_google', $motivo->value);
    $html = html_entity_decode(Blade::render('<x-rechazo-google />'));

    expect($html)->toContain('role="alert"')->toContain($motivo->mensaje());
    expect(str_contains($html, route('registro')))->toBe($motivo === MotivoDeRechazoConGoogle::SinCuenta);
})->with(MotivoDeRechazoConGoogle::cases());

it('no pinta un rechazo de Google sin motivo o con uno desconocido (004)', function () {
    expect(trim(Blade::render('<x-rechazo-google />')))->toBe('');

    session()->now('rechazo_google', '<b>otro</b>');
    expect(trim(Blade::render('<x-rechazo-google />')))->toBe('');
});

it('pinta la lista desplegable con grupos, la opción elegida, el valor anterior y el error (016)', function () {
    compartirErrores([]);
    $plantilla = '<x-seleccion nombre="persona" etiqueta="Persona" :opciones="[\'Staff\' => [3 => \'Ana\', 4 => \'Luis\'], \'otra\' => \'Otra\']" valor="3" vacia="Todas" />';

    expect(Blade::render($plantilla))
        ->toContain('<label for="campo-persona"')
        ->toContain('id="campo-persona"')
        ->toContain('<option value="">Todas</option>')
        ->toContain('<optgroup label="Staff">')
        ->toMatch('/<option value="3"\s+selected>Ana/')
        ->toMatch('/<option value="4"\s*>Luis/')
        ->toMatch('/<option value="otra"\s*>Otra/')
        ->not->toContain('aria-invalid');

    compartirErrores(['persona' => 'Elige otra.']);
    session()->flashInput(['persona' => '4']);
    request()->setLaravelSession(session()->driver());

    expect(Blade::render($plantilla))
        ->toMatch('/<option value="4"\s+selected>Luis/')
        ->toContain('aria-describedby="campo-persona-error"')
        ->toContain('Elige otra.');
});
