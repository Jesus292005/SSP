<?php

use App\Acciones\AsignarStaff;
use App\Acciones\LimitarEnviosDeLaAdministradora;
use App\Mail\AsignacionAUnEvento;
use App\Models\Evento;
use App\Models\RegistroAuditoria;
use App\Models\Suplencia;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

// Historia 3: asignar staff y correo 9 (007, FR-017 a FR-021 y FR-033; research §4 y §5).

beforeEach(function () {
    Mail::fake();
    $this->administradora = User::factory()->administradora()->create();
    $this->evento = Evento::factory()->inscripcionesAbiertas()->create();
});

function envios(User $usuario): int
{
    return (int) RateLimiter::attempts(LimitarEnviosDeLaAdministradora::PREFIJO_DE_LA_CLAVE.$usuario->id);
}

it('muestra las casillas con las personas asignadas marcadas', function () {
    $asignada = User::factory()->staff()->create();
    $otra = User::factory()->staff()->create();
    $this->evento->staff()->attach($asignada);

    $html = $this->actingAs($this->administradora)->get(route('administracion.eventos.staff', $this->evento))->assertOk()->getContent();

    expect($html)->toMatch('/value="'.$asignada->id.'"\s+checked/')->not->toMatch('/value="'.$otra->id.'"\s+checked/');
});

it('guarda altas y bajas, las registra y avisa solo a quien se agrega', function () {
    [$queda, $sale, $entra] = User::factory()->staff()->count(3)->create();
    $this->evento->staff()->attach([$queda->id, $sale->id]);

    $this->actingAs($this->administradora)
        ->put(route('administracion.eventos.staff.guardar', $this->evento), ['staff' => [$queda->id, $entra->id]])
        ->assertRedirect(route('administracion.eventos.ver', $this->evento));

    expect($this->evento->staff()->orderBy('users.id')->pluck('users.id')->all())->toBe([$queda->id, $entra->id])
        ->and(RegistroAuditoria::orderBy('id')->get(['accion', 'campos'])->map(fn ($registro) => [$registro->accion, $registro->campos])->all())
        ->toEqual([['evento.staff_asignado', ['user_id' => $entra->id]], ['evento.staff_quitado', ['user_id' => $sale->id]]])
        ->and(envios($this->administradora))->toBe(1);
    Mail::assertSentCount(1);
    Mail::assertSent(AsignacionAUnEvento::class, fn (AsignacionAUnEvento $correo) => $correo->hasTo($entra->email));
});

it('permite quitar a todas las personas, sin correo ni consumir el límite', function () {
    $this->evento->staff()->attach(User::factory()->staff()->create());

    $this->actingAs($this->administradora)->put(route('administracion.eventos.staff.guardar', $this->evento))->assertSessionHasNoErrors();

    expect($this->evento->staff()->count())->toBe(0)->and(envios($this->administradora))->toBe(0);
    Mail::assertNothingSent();
});

it('no avisa en un borrador ni a una persona invitada', function () {
    $borrador = Evento::factory()->create();
    $activa = User::factory()->staff()->create();
    $invitada = User::factory()->invitado()->create();

    $this->actingAs($this->administradora)->put(route('administracion.eventos.staff.guardar', $borrador), ['staff' => [$activa->id]]);
    $this->put(route('administracion.eventos.staff.guardar', $this->evento), ['staff' => [$invitada->id]]);

    expect($borrador->staff()->count())->toBe(1)->and($this->evento->staff()->count())->toBe(1);
    Mail::assertNothingSent();
});

it('permite cambiar el staff en curso y avisa a quien se agrega', function () {
    $evento = Evento::factory()->enCurso()->create();
    $persona = User::factory()->staff()->create();

    $this->actingAs($this->administradora)->put(route('administracion.eventos.staff.guardar', $evento), ['staff' => [$persona->id]])->assertSessionHasNoErrors();

    Mail::assertSent(AsignacionAUnEvento::class, 1);
});

it('rechaza cambiar el staff de un evento finalizado o cancelado', function (string $estado) {
    $evento = Evento::factory()->{$estado}()->create();
    $persona = User::factory()->staff()->create();

    $this->actingAs($this->administradora)->get(route('administracion.eventos.staff', $evento))->assertForbidden();
    $this->put(route('administracion.eventos.staff.guardar', $evento), ['staff' => [$persona->id]])->assertForbidden();

    expect($evento->staff()->count())->toBe(0);
})->with(['finalizado', 'cancelado']);

it('vuelve a revisar el estado con el evento bloqueado', function () {
    Evento::query()->update(['estado' => 'cancelado']);

    app(AsignarStaff::class)->ejecutar($this->administradora, $this->evento, []);
})->throws(AuthorizationException::class);

it('no acepta cuentas desactivadas, de padres, de la administradora ni inexistentes', function (string $caso) {
    $id = match ($caso) {
        'desactivada' => User::factory()->desactivado()->create()->id,
        'padre' => User::factory()->padre()->create()->id,
        'administradora' => $this->administradora->id,
        'inexistente' => 99999,
        'texto' => 'abc',
    };

    $this->actingAs($this->administradora)
        ->put(route('administracion.eventos.staff.guardar', $this->evento), ['staff' => [$id]])
        ->assertSessionHasErrors('staff.0');

    expect($this->evento->staff()->count())->toBe(0);
})->with(['desactivada', 'padre', 'administradora', 'inexistente', 'texto']);

it('ignora una casilla repetida', function () {
    $persona = User::factory()->staff()->create();

    $this->actingAs($this->administradora)->put(route('administracion.eventos.staff.guardar', $this->evento), ['staff' => [$persona->id, $persona->id]]);

    expect($this->evento->staff()->count())->toBe(1);
    Mail::assertSentCount(1);
});

it('conserva a una persona desactivada que ya estaba en un evento en curso', function () {
    $evento = Evento::factory()->enCurso()->create();
    $desactivada = User::factory()->desactivado()->create();
    $evento->staff()->attach($desactivada);

    $this->actingAs($this->administradora)->put(route('administracion.eventos.staff.guardar', $evento), []);

    expect($evento->staff()->pluck('users.id')->all())->toBe([$desactivada->id])->and(RegistroAuditoria::count())->toBe(0);
});

it('no guarda ni avisa al superar los 30 envíos por hora', function () {
    $clave = LimitarEnviosDeLaAdministradora::PREFIJO_DE_LA_CLAVE.$this->administradora->id;
    RateLimiter::increment($clave, 3600, 30);

    $this->actingAs($this->administradora)
        ->put(route('administracion.eventos.staff.guardar', $this->evento), ['staff' => [User::factory()->staff()->create()->id]])
        ->assertSessionHas('aviso.titulo', 'Espera unos minutos');

    expect($this->evento->staff()->count())->toBe(0)->and(RegistroAuditoria::count())->toBe(0);
    Mail::assertNothingSent();
});

it('deja asignar a la suplente y lo niega al staff y a los padres', function () {
    $persona = User::factory()->staff()->create();

    foreach (['staff', 'padre'] as $rol) {
        $this->actingAs(User::factory()->{$rol}()->create())->get(route('administracion.eventos.staff', $this->evento))->assertForbidden();
        $this->put(route('administracion.eventos.staff.guardar', $this->evento), ['staff' => [$persona->id]])->assertForbidden();
    }
    expect($this->evento->staff()->count())->toBe(0);

    $this->actingAs(Suplencia::factory()->vigente()->create()->user)
        ->put(route('administracion.eventos.staff.guardar', $this->evento), ['staff' => [$persona->id]]);
    expect($this->evento->staff()->count())->toBe(1);
});
