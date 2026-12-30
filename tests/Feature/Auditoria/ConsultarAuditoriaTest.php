<?php

use App\Enums\RolEfectivo;
use App\Models\Evento;
use App\Models\RegistroAuditoria;
use App\Models\Suplencia;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

// Historia 1: ver qué ha pasado en el sistema (016, FR-001 a FR-010 y FR-017).

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-10-30 12:00:00'));
    $this->administradora = User::factory()->administradora()->create(['nombre' => 'Elena', 'apellido_paterno' => 'Mora', 'apellido_materno' => null]);
});

/**
 * Texto visible de un registro en la pantalla, sin etiquetas y con espacios simples.
 */
function textoDelRegistro(string $html, RegistroAuditoria $registro): string
{
    $fila = Str::before(Str::after($html, 'data-registro="'.$registro->id.'"'), '</li>');

    return trim((string) preg_replace('/\s+/', ' ', html_entity_decode(strip_tags('<li '.$fila))));
}

it('muestra los registros del más reciente al más antiguo, en español', function () {
    $evento = Evento::factory()->create(['nombre' => 'Taller de robótica']);
    $primero = RegistroAuditoria::factory()->de($this->administradora)->accion('evento.creado', $evento)->create(['created_at' => '2026-10-28 09:05:00']);
    $segundo = RegistroAuditoria::factory()->de($this->administradora)->accion('evento.inscripciones_abiertas', $evento)->create(['created_at' => '2026-10-29 18:40:00']);

    $respuesta = $this->actingAs($this->administradora)->get(route('administracion.auditoria'))
        ->assertOk()
        ->assertSee('2 registros')
        ->assertSeeInOrder(['data-registro="'.$segundo->id.'"', 'data-registro="'.$primero->id.'"'], false);

    expect(textoDelRegistro($respuesta->getContent(), $segundo))
        ->toContain('29 oct 2026, 18:40')->toContain('Elena Mora')->toContain('Administradora')
        ->toContain('Inscripciones abiertas')->toContain('Taller de robótica')
        ->not->toContain('evento.inscripciones_abiertas');
});

it('muestra el rol con el que actuó la persona aunque la suplencia haya terminado', function () {
    $staff = User::factory()->staff()->create();
    Suplencia::factory()->vencida()->create(['user_id' => $staff->id, 'otorgada_por' => $this->administradora->id]);
    $registro = RegistroAuditoria::factory()->de($staff, RolEfectivo::Suplente)->accion('evento.creado')->create();

    $html = $this->actingAs($this->administradora)->get(route('administracion.auditoria'))->getContent();

    expect(textoDelRegistro($html, $registro))->toContain($staff->nombreCompleto().' Suplente');
});

it('muestra lo que cambió, con el valor anterior y el nuevo, y la IP', function () {
    $evento = Evento::factory()->create();
    $registro = RegistroAuditoria::factory()->de($this->administradora)->accion('evento.editado', $evento, [
        'lugar' => ['antes' => null, 'despues' => 'E40. Sala A'],
        'fecha' => ['antes' => '2026-11-27', 'despues' => '2026-12-04'],
        'cupo' => ['antes' => 20, 'despues' => 25],
    ])->create(['ip' => '203.0.113.9']);

    $html = $this->actingAs($this->administradora)->get(route('administracion.auditoria'))->getContent();

    expect(textoDelRegistro($html, $registro))
        ->toContain('Lugar Antes: Vacío Después: E40. Sala A')
        ->toContain('Fecha Antes: 27 nov 2026 Después: 4 dic 2026')
        ->toContain('Cupo Antes: 20 Después: 25')
        ->toContain('Dirección IP 203.0.113.9');
});

it('muestra solo el nombre de un campo personal y explica por qué', function () {
    $registro = RegistroAuditoria::factory()->de($this->administradora)
        ->accion('cuenta.editada', User::factory()->padre()->create(), ['telefono' => null])->create();

    $html = $this->actingAs($this->administradora)->get(route('administracion.auditoria'))->getContent();

    expect(textoDelRegistro($html, $registro))->toContain('Teléfono El valor no se guarda por privacidad.');
});

it('traduce los valores fijos, los sí o no y las fechas con hora', function (string $accion, array $campos, string $esperado) {
    $registro = RegistroAuditoria::factory()->de($this->administradora)->accion($accion, null, $campos)->create();

    $html = $this->actingAs($this->administradora)->get(route('administracion.auditoria'))->getContent();

    expect(textoDelRegistro($html, $registro))->toContain($esperado);
})->with([
    'origen' => ['sesion.iniciada', ['origen' => 'google'], 'Forma de entrar o registrarse Con Google'],
    'motivo' => ['sesion.fallida', ['motivo' => 'cuenta_desactivada'], 'Motivo La cuenta está desactivada'],
    'sí o no' => ['avisos.cambiados', ['recibe_avisos' => false], 'Recibe avisos de nuevos eventos No'],
    'fecha y hora' => ['invitacion.enviada', ['expira_en' => '2026-11-06 10:30:00'], 'La invitación vence 6 nov 2026, 10:30'],
    'campo y valor sin nombre' => ['cuenta.editada', ['otro_campo' => 'otro_valor'], 'otro_campo otro_valor'],
]);

it('muestra el nombre de la persona que menciona un registro, no su número', function () {
    $staff = User::factory()->staff()->create(['nombre' => 'Ana', 'apellido_paterno' => 'Robles', 'apellido_materno' => 'Ibarra']);
    $registro = RegistroAuditoria::factory()->de($this->administradora)
        ->accion('evento.staff_asignado', Evento::factory()->create(), ['user_id' => $staff->id])->create();
    $suplencia = Suplencia::factory()->create(['user_id' => $staff->id, 'otorgada_por' => $this->administradora->id]);
    $otorgada = RegistroAuditoria::factory()->de($this->administradora)->accion('suplencia.otorgada', $suplencia, ['user_id' => 999999])->create();

    $html = $this->actingAs($this->administradora)->get(route('administracion.auditoria'))->getContent();

    expect(textoDelRegistro($html, $registro))->toContain('Persona Ana Robles Ibarra')
        ->and(textoDelRegistro($html, $otorgada))->toContain('Suplencia de Ana Robles Ibarra')->toContain('Persona Cuenta eliminada');
});

it('distingue una cuenta eliminada, un intento sin cuenta y al sistema', function () {
    $padre = User::factory()->padre()->create(['nombre' => 'Berenice', 'email' => 'berenice@example.com', 'telefono' => '6469998877']);
    $deEliminada = RegistroAuditoria::factory()->de($padre)->accion('cuenta.creada', $padre, ['rol' => 'padre'])->create();
    $sinCuenta = RegistroAuditoria::factory()->create();
    $sistema = RegistroAuditoria::factory()->accion('cuenta.creada', $this->administradora)->create(['ip' => null]);
    $padre->delete();

    $respuesta = $this->actingAs($this->administradora)->get(route('administracion.auditoria'))
        ->assertDontSee('Berenice')->assertDontSee('berenice@example.com')->assertDontSee('6469998877');
    $html = $respuesta->getContent();

    expect(textoDelRegistro($html, $deEliminada))->toContain('Cuenta eliminada Padre')->toContain('Sobre: Cuenta eliminada')
        ->and(textoDelRegistro($html, $sinCuenta))->toContain('Sin cuenta')
        ->and(textoDelRegistro($html, $sistema))->toContain('Sistema')->toContain('Sin dirección');
});

it('conserva el nombre de un evento eliminado solo en el registro de su eliminación', function () {
    $evento = Evento::factory()->create(['nombre' => 'Taller cancelado']);
    $creado = RegistroAuditoria::factory()->de($this->administradora)->accion('evento.inscripciones_abiertas', $evento)->create();
    $eliminado = RegistroAuditoria::factory()->de($this->administradora)->accion('evento.eliminado', $evento, ['nombre' => 'Taller cancelado', 'fecha' => '2026-11-27'])->create();
    $evento->delete();

    $html = $this->actingAs($this->administradora)->get(route('administracion.auditoria'))->getContent();

    expect(textoDelRegistro($html, $creado))->toContain('Sobre: Evento eliminado')->not->toContain('Taller cancelado')
        ->and(textoDelRegistro($html, $eliminado))->toContain('Nombre Taller cancelado');
});

it('muestra el código de una acción o un elemento que no conoce, sin fallar', function () {
    $registro = RegistroAuditoria::factory()->de($this->administradora)->accion('taller.inventado')->create(['entidad_tipo' => 'Taller', 'entidad_id' => 7]);

    $html = $this->actingAs($this->administradora)->get(route('administracion.auditoria'))->assertOk()->getContent();

    expect(textoDelRegistro($html, $registro))->toContain('taller.inventado')->toContain('Taller 7')->not->toContain('Ver todo lo de');
});

it('muestra como texto las etiquetas guardadas en un valor', function () {
    RegistroAuditoria::factory()->de($this->administradora)
        ->accion('evento.cancelado', Evento::factory()->create(), ['mensaje' => '<script>alert(1)</script>'])->create();

    $this->actingAs($this->administradora)->get(route('administracion.auditoria'))
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('<script>alert(1)</script>');
});

it('reparte los registros en páginas de 25', function () {
    RegistroAuditoria::factory()->count(30)->create();

    $this->actingAs($this->administradora)->get(route('administracion.auditoria'))
        ->assertSee('30 registros')->assertSee('Página 1 de 2')
        ->assertViewHas('registros', fn (array $registros): bool => count($registros) === 25);
    $this->get(route('administracion.auditoria', ['page' => 2]))
        ->assertSee('Página 2 de 2')
        ->assertViewHas('registros', fn (array $registros): bool => count($registros) === 5);
});

it('hace el mismo número de consultas con 2 registros que con 25', function () {
    $contar = function (): int {
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->get(route('administracion.auditoria'))->assertOk();

        return count(DB::getQueryLog());
    };
    $crear = function (int $cantidad): void {
        foreach (range(1, $cantidad) as $numero) {
            $staff = User::factory()->staff()->create();
            RegistroAuditoria::factory()->de($staff)->accion('evento.staff_asignado', Evento::factory()->create(), ['user_id' => $staff->id])->create();
            RegistroAuditoria::factory()->de($staff)->accion('suplencia.otorgada', Suplencia::factory()->create(['user_id' => $staff->id, 'otorgada_por' => $this->administradora->id]))->create();
        }
    };
    $this->actingAs($this->administradora);

    $crear(1);
    $conPocos = $contar();
    $crear(12);

    expect($contar())->toBe($conPocos);
});

it('no deja un registro nuevo al consultarla', function () {
    RegistroAuditoria::factory()->create();

    $this->actingAs($this->administradora)->get(route('administracion.auditoria'))->assertOk();

    expect(RegistroAuditoria::count())->toBe(1);
});

it('muestra un estado vacío cuando no hay registros', function () {
    $this->actingAs($this->administradora)->get(route('administracion.auditoria'))
        ->assertSee('Todavía no hay registros')->assertDontSee('Quitar filtros');
});

it('solo se puede leer: no hay rutas para crear, editar ni borrar', function () {
    $rutas = collect(Route::getRoutes()->getRoutes())->filter(fn ($ruta): bool => str_contains($ruta->uri(), 'auditoria'));

    expect($rutas)->toHaveCount(1)
        ->and($rutas->first()->methods())->toBe(['GET', 'HEAD']);
});

it('niega el acceso a la suplente, al staff y a los padres, y no la muestra en su menú', function (string $rol) {
    $usuario = User::factory()->{$rol === 'suplente' ? 'staff' : $rol}()->create();

    if ($rol === 'suplente') {
        Suplencia::factory()->vigente()->create(['user_id' => $usuario->id, 'otorgada_por' => $this->administradora->id]);
    }

    $this->actingAs($usuario)->get(route('administracion.auditoria'))->assertForbidden();
    // También con filtros que no son válidos: la autorización va antes que la validación.
    $this->get(route('administracion.auditoria', ['persona' => 'x']))->assertForbidden();
    $this->get(route($usuario->rutaInicio()))->assertOk()->assertDontSee(route('administracion.auditoria'));
})->with(['suplente', 'staff', 'padre']);

it('sin sesión lleva a iniciar sesión', function () {
    $this->get(route('administracion.auditoria'))->assertRedirect(route('login'));
});

it('está en el menú de la administradora', function () {
    $this->actingAs($this->administradora)->get(route('administracion.inicio'))
        ->assertSee(route('administracion.auditoria'))->assertSee('Auditoría');
});
