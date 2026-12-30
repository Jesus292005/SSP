<?php

use App\Acciones\LimitarEnviosDeLaAdministradora;
use App\Mail\InvitacionDeStaff;
use App\Models\InvitacionStaff;
use App\Models\RegistroAuditoria;
use App\Models\Suplencia;
use App\Models\User;
use Database\Factories\InvitacionStaffFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Mailer\Exception\TransportException;

// Historia 3: reenviar o cancelar la invitación (FR-005, FR-014a y FR-031a; research §4 y §5;
// contracts/rutas.md).

beforeEach(function () {
    Mail::fake();
    $this->freezeSecond();
    $this->administradora = User::factory()->administradora()->create();
    $this->invitacion = InvitacionStaff::factory()->create([
        'enviada_por' => $this->administradora->id,
        'created_at' => now()->subDays(2),
        'expira_en' => now()->addDays(5),
    ]);
    $this->cuenta = $this->invitacion->user;
});

function enlaceAnterior(InvitacionStaff $invitacion): string
{
    return URL::temporarySignedRoute('staff.activar', $invitacion->expira_en, ['token' => InvitacionStaffFactory::TOKEN]);
}

function enviosHechos(User $administradora, int $cuantos): void
{
    foreach (range(1, $cuantos) as $envio) {
        RateLimiter::hit(LimitarEnviosDeLaAdministradora::PREFIJO_DE_LA_CLAVE.$administradora->id, LimitarEnviosDeLaAdministradora::SEGUNDOS);
    }
}

it('ofrece reenviar y cancelar solo en las filas con la invitación sin aceptar', function () {
    $activa = User::factory()->staff()->create();
    $desactivada = User::factory()->desactivado()->create();

    $this->actingAs($this->administradora)->get(route('administracion.staff'))
        ->assertSee('action="'.route('administracion.staff.reenviar-invitacion', $this->cuenta).'"', false)
        ->assertSee('action="'.route('administracion.staff.cancelar-invitacion', $this->cuenta).'"', false)
        ->assertSee('Reenviar invitación')
        ->assertSee('Cancelar invitación')
        ->assertDontSee(route('administracion.staff.reenviar-invitacion', $activa))
        ->assertDontSee(route('administracion.staff.cancelar-invitacion', $activa))
        ->assertDontSee(route('administracion.staff.reenviar-invitacion', $desactivada))
        ->assertDontSee(route('administracion.staff.cancelar-invitacion', $desactivada));
});

it('reenvía la invitación con un enlace nuevo y deja sin efecto el anterior', function (bool $vencida) {
    if ($vencida) {
        $this->invitacion->update(['expira_en' => now()->subDay()]);
    }
    $anterior = enlaceAnterior($this->invitacion);

    $this->actingAs($this->administradora)
        ->from(route('administracion.staff'))
        ->post(route('administracion.staff.reenviar-invitacion', $this->cuenta))
        ->assertRedirect(route('administracion.staff'))
        ->assertSessionHas('aviso.tipo', 'exito');

    $nueva = InvitacionStaff::sole();
    expect($nueva->id)->not->toBe($this->invitacion->id)
        ->and($nueva->user_id)->toBe($this->cuenta->id)
        ->and($nueva->expira_en->equalTo(now()->addDays(7)))->toBeTrue()
        ->and($nueva->created_at->equalTo(now()))->toBeTrue();

    $enlaceNuevo = null;
    Mail::assertSent(InvitacionDeStaff::class, function (InvitacionDeStaff $correo) use (&$enlaceNuevo) {
        $enlaceNuevo = $correo->enlace;

        return $correo->hasTo($this->cuenta->email);
    });

    auth()->guard('web')->logout();
    $this->get(enlaceAnterior($this->invitacion))->assertSee('Este enlace ya no es válido');
    $this->get($enlaceNuevo)->assertSee('Crear contraseña y entrar');

    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe('invitacion.reenviada')
        ->and($registro->entidad_id)->toBe($this->cuenta->id)
        ->and($registro->campos)->toBe(['expira_en' => $nueva->expira_en->format('Y-m-d H:i:s')]);
})->with(['vigente' => false, 'vencida' => true]);

it('muestra la fecha del reenvío en la lista', function () {
    $this->actingAs($this->administradora)->post(route('administracion.staff.reenviar-invitacion', $this->cuenta));

    $this->actingAs($this->administradora)->get(route('administracion.staff'))
        ->assertSee('Enviada el '.str_replace('.', '', now()->translatedFormat('j M Y')).' · aún sin activar');
});

it('no borra la invitación anterior si falla el envío', function () {
    Mail::shouldReceive('to')->andThrow(new TransportException('falla simulada'));

    $this->actingAs($this->administradora)
        ->from(route('administracion.staff'))
        ->post(route('administracion.staff.reenviar-invitacion', $this->cuenta))
        ->assertRedirect(route('administracion.staff'))
        ->assertSessionHas('aviso.tipo', 'error');

    expect(InvitacionStaff::sole()->id)->toBe($this->invitacion->id)
        ->and(RegistroAuditoria::exists())->toBeFalse()
        ->and(RateLimiter::attempts(LimitarEnviosDeLaAdministradora::PREFIJO_DE_LA_CLAVE.$this->administradora->id))->toBe(0);
});

it('al llegar a 30 envíos en una hora no reenvía y avisa que espere', function () {
    enviosHechos($this->administradora, 29);

    $this->actingAs($this->administradora)->post(route('administracion.staff.reenviar-invitacion', $this->cuenta))
        ->assertSessionHas('aviso.tipo', 'exito');
    $despuesDelTrigesimo = InvitacionStaff::sole();

    $this->actingAs($this->administradora)
        ->from(route('administracion.staff'))
        ->post(route('administracion.staff.reenviar-invitacion', $this->cuenta))
        ->assertRedirect(route('administracion.staff'))
        ->assertSessionHas('aviso', [
            'tipo' => 'advertencia',
            'titulo' => 'Espera unos minutos',
            'texto' => 'Hiciste varios intentos seguidos. Espera unos minutos antes de volver a intentarlo.',
        ]);

    expect(InvitacionStaff::sole()->id)->toBe($despuesDelTrigesimo->id)
        ->and(RegistroAuditoria::count())->toBe(1);
    Mail::assertSentCount(1);

    $this->travel(1)->hours();
    $this->travel(1)->seconds();

    $this->actingAs($this->administradora)->post(route('administracion.staff.reenviar-invitacion', $this->cuenta))
        ->assertSessionHas('aviso.tipo', 'exito');
    Mail::assertSentCount(2);
});

it('cuenta los envíos de cada administradora por separado', function () {
    $otraAdministradora = User::factory()->administradora()->create();
    enviosHechos($otraAdministradora, 30);

    $this->actingAs($this->administradora)->post(route('administracion.staff.reenviar-invitacion', $this->cuenta))
        ->assertSessionHas('aviso.tipo', 'exito');
});

it('cancela la invitación: borra la cuenta y sus invitaciones, y el correo se puede volver a invitar', function () {
    $correo = $this->cuenta->email;
    $idDeLaCuenta = $this->cuenta->id;
    DB::table('password_reset_tokens')->insert(['email' => $correo, 'token' => 'hash', 'created_at' => now()]);

    $this->actingAs($this->administradora)
        ->delete(route('administracion.staff.cancelar-invitacion', $this->cuenta))
        ->assertRedirect(route('administracion.staff'))
        ->assertSessionHas('aviso.tipo', 'exito');

    expect(User::find($idDeLaCuenta))->toBeNull()
        ->and(InvitacionStaff::exists())->toBeFalse()
        ->and(DB::table('password_reset_tokens')->where('email', $correo)->exists())->toBeFalse();

    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe('invitacion.cancelada')
        ->and($registro->entidad_id)->toBe($idDeLaCuenta)
        ->and($registro->campos)->toBeNull();

    auth()->guard('web')->logout();
    $this->get(enlaceAnterior($this->invitacion))->assertSee('Este enlace ya no es válido');
    Mail::assertNothingSent();

    $this->actingAs($this->administradora)->post(route('administracion.staff.invitar'), [
        'nombre' => 'Otra', 'apellido_paterno' => 'Vez', 'email' => $correo,
    ])->assertSessionHasNoErrors();
});

it('rechaza reenviar o cancelar la invitación de una cuenta activa o desactivada', function (string $estado) {
    $cuenta = User::factory()->{$estado}()->create();

    $this->actingAs($this->administradora)->post(route('administracion.staff.reenviar-invitacion', $cuenta))->assertForbidden();
    $this->actingAs($this->administradora)->delete(route('administracion.staff.cancelar-invitacion', $cuenta))->assertForbidden();

    expect($cuenta->fresh())->not->toBeNull();
    Mail::assertNothingSent();
})->with(['staff', 'desactivado']);

it('responde 404 con una cuenta que no es staff', function (string $rol) {
    $cuenta = User::factory()->{$rol}()->create();

    $this->actingAs($this->administradora)->post(route('administracion.staff.reenviar-invitacion', $cuenta))->assertNotFound();
    $this->actingAs($this->administradora)->delete(route('administracion.staff.cancelar-invitacion', $cuenta))->assertNotFound();
})->with(['administradora', 'padre']);

it('niega reenviar y cancelar a la suplente, al staff y a los padres', function (string $quien) {
    $usuario = match ($quien) {
        'suplente' => Suplencia::factory()->vigente()->create()->user,
        'staff' => User::factory()->staff()->create(),
        'padre' => User::factory()->padre()->create(),
    };

    $this->actingAs($usuario)->post(route('administracion.staff.reenviar-invitacion', $this->cuenta))->assertForbidden();
    $this->actingAs($usuario)->delete(route('administracion.staff.cancelar-invitacion', $this->cuenta))->assertForbidden();

    expect(InvitacionStaff::sole()->id)->toBe($this->invitacion->id);
    Mail::assertNothingSent();
})->with(['suplente', 'staff', 'padre']);

it('manda a iniciar sesión sin sesión', function () {
    $this->post(route('administracion.staff.reenviar-invitacion', $this->cuenta))->assertRedirect(route('login'));
    $this->delete(route('administracion.staff.cancelar-invitacion', $this->cuenta))->assertRedirect(route('login'));
});

it('no incluye el nombre ni el correo en la auditoría de la cancelación', function () {
    $this->actingAs($this->administradora)->delete(route('administracion.staff.cancelar-invitacion', $this->cuenta));

    expect(json_encode(RegistroAuditoria::sole()->toArray()))
        ->not->toContain($this->cuenta->apellido_paterno)
        ->not->toContain($this->cuenta->email);
});
