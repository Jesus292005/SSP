<?php

use App\Acciones\LimitarEnviosDeLaAdministradora;
use App\Mail\InvitacionDeStaff;
use App\Models\InvitacionStaff;
use App\Models\RegistroAuditoria;
use App\Models\Suplencia;
use App\Models\User;
use Database\Factories\InvitacionStaffFactory;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Mailer\Exception\TransportException;

// Historia 4: editar una cuenta de staff y enviarle el correo para restablecer la contraseña
// (FR-014, FR-014a y FR-015; research §4; contracts/rutas.md).

beforeEach(function () {
    Mail::fake();
    Notification::fake();
    $this->administradora = User::factory()->administradora()->create();
    $this->activa = User::factory()->staff()->create(['nombre' => 'Carlos', 'apellido_paterno' => 'Méndez', 'apellido_materno' => 'Soto', 'email' => 'carlos.mendez@example.com']);
    $this->invitacion = InvitacionStaff::factory()->create(['enviada_por' => $this->administradora->id]);
    $this->invitado = $this->invitacion->user;
});

function datosDeEdicion(User $cuenta, array $cambios = []): array
{
    return array_merge([
        'nombre' => $cuenta->nombre,
        'apellido_paterno' => $cuenta->apellido_paterno,
        'apellido_materno' => $cuenta->apellido_materno,
        'email' => $cuenta->email,
    ], $cambios);
}

function llenarEnvios(User $administradora, int $cuantos): void
{
    foreach (range(1, $cuantos) as $envio) {
        RateLimiter::hit(LimitarEnviosDeLaAdministradora::PREFIJO_DE_LA_CLAVE.$administradora->id, LimitarEnviosDeLaAdministradora::SEGUNDOS);
    }
}

it('ofrece "Editar" en los tres estados', function () {
    $desactivada = User::factory()->desactivado()->create();

    $respuesta = $this->actingAs($this->administradora)->get(route('administracion.staff'));

    foreach ([$this->activa, $this->invitado, $desactivada] as $cuenta) {
        $respuesta->assertSee(route('administracion.staff.editar', $cuenta));
    }
    $respuesta->assertSee('En “Editar” también puedes enviar un correo para restablecer la contraseña.');
});

it('muestra el correo editable solo en una invitación sin aceptar', function () {
    $this->actingAs($this->administradora)->get(route('administracion.staff.editar', $this->invitado))
        ->assertOk()
        ->assertSee('name="email"', false)
        ->assertDontSee('Enviar correo para restablecer la contraseña');

    $this->actingAs($this->administradora)->get(route('administracion.staff.editar', $this->activa))
        ->assertOk()
        ->assertSee('carlos.mendez@example.com')
        ->assertDontSee('name="email"', false)
        ->assertSee('Enviar correo para restablecer la contraseña');
});

it('guarda el nombre y registra solo los nombres de los campos que cambiaron', function () {
    $this->actingAs($this->administradora)
        ->put(route('administracion.staff.actualizar', $this->activa), datosDeEdicion($this->activa, ['nombre' => 'Carlos Alberto', 'apellido_materno' => '']))
        ->assertRedirect(route('administracion.staff'))
        ->assertSessionHas('aviso.tipo', 'exito');

    $this->activa->refresh();
    expect($this->activa->nombre)->toBe('Carlos Alberto')
        ->and($this->activa->apellido_materno)->toBeNull();

    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe('cuenta.editada')
        ->and($registro->entidad_id)->toBe($this->activa->id)
        ->and($registro->campos)->toEqual(['nombre' => null, 'apellido_materno' => null]);
});

it('no registra nada si no hubo cambios', function () {
    $this->actingAs($this->administradora)
        ->put(route('administracion.staff.actualizar', $this->activa), datosDeEdicion($this->activa))
        ->assertRedirect(route('administracion.staff'));

    expect(RegistroAuditoria::exists())->toBeFalse();
});

it('cambia el correo de una invitación y envía el correo 3 al correo nuevo', function () {
    $anterior = URL::temporarySignedRoute('staff.activar', $this->invitacion->expira_en, ['token' => InvitacionStaffFactory::TOKEN]);

    $this->actingAs($this->administradora)
        ->put(route('administracion.staff.actualizar', $this->invitado), datosDeEdicion($this->invitado, ['email' => ' Nuevo.Correo@Example.com']))
        ->assertRedirect(route('administracion.staff'))
        ->assertSessionHas('aviso.titulo', 'Enviamos la invitación al correo nuevo');

    expect($this->invitado->fresh()->email)->toBe('nuevo.correo@example.com')
        ->and(InvitacionStaff::sole()->id)->not->toBe($this->invitacion->id);
    Mail::assertSent(InvitacionDeStaff::class, fn (InvitacionDeStaff $correo) => $correo->hasTo('nuevo.correo@example.com'));

    $registros = RegistroAuditoria::orderBy('id')->get();
    expect($registros->pluck('accion')->all())->toBe(['correo.cambiado', 'invitacion.reenviada'])
        ->and($registros[0]->campos)->toBeNull()
        ->and(json_encode($registros->pluck('campos')))->not->toContain('example.com');

    auth()->guard('web')->logout();
    $this->get($anterior)->assertSee('Este enlace ya no es válido');
});

it('registra también el cambio de nombre junto con el de correo', function () {
    $this->actingAs($this->administradora)
        ->put(route('administracion.staff.actualizar', $this->invitado), datosDeEdicion($this->invitado, ['nombre' => 'Otro', 'email' => 'otro@example.com']));

    expect(RegistroAuditoria::orderBy('id')->pluck('accion')->all())->toBe(['cuenta.editada', 'correo.cambiado', 'invitacion.reenviada']);
});

it('rechaza un correo que ya tiene otra cuenta', function () {
    $this->actingAs($this->administradora)
        ->from(route('administracion.staff.editar', $this->invitado))
        ->put(route('administracion.staff.actualizar', $this->invitado), datosDeEdicion($this->invitado, ['email' => 'carlos.mendez@example.com']))
        ->assertRedirect(route('administracion.staff.editar', $this->invitado))
        ->assertSessionHasErrors('email');

    Mail::assertNothingSent();
});

it('no cambia el correo de una cuenta activa o desactivada aunque se envíe', function (string $estado) {
    $cuenta = $estado === 'activa' ? $this->activa : User::factory()->desactivado()->create();
    $correo = $cuenta->email;

    $this->actingAs($this->administradora)
        ->put(route('administracion.staff.actualizar', $cuenta), datosDeEdicion($cuenta, ['email' => 'otro@example.com']))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('administracion.staff'));

    expect($cuenta->fresh()->email)->toBe($correo)
        ->and(RegistroAuditoria::exists())->toBeFalse();
    Mail::assertNothingSent();
})->with(['activa', 'desactivada']);

it('valida los nombres', function () {
    $this->actingAs($this->administradora)
        ->put(route('administracion.staff.actualizar', $this->activa), datosDeEdicion($this->activa, ['nombre' => '', 'apellido_paterno' => '']))
        ->assertSessionHasErrors(['nombre', 'apellido_paterno']);
});

it('no guarda nada si falla el envío al cambiar el correo', function () {
    Mail::shouldReceive('to')->andThrow(new TransportException('falla simulada'));

    $this->actingAs($this->administradora)
        ->from(route('administracion.staff.editar', $this->invitado))
        ->put(route('administracion.staff.actualizar', $this->invitado), datosDeEdicion($this->invitado, ['nombre' => 'Otro', 'email' => 'otro@example.com']))
        ->assertRedirect(route('administracion.staff.editar', $this->invitado))
        ->assertSessionHas('aviso.tipo', 'error');

    $fresca = $this->invitado->fresh();
    expect($fresca->email)->toBe($this->invitado->email)
        ->and($fresca->nombre)->toBe($this->invitado->nombre)
        ->and(InvitacionStaff::sole()->id)->toBe($this->invitacion->id)
        ->and(RegistroAuditoria::exists())->toBeFalse();
});

it('envía el correo 2 dos veces seguidas y lo registra', function () {
    $this->actingAs($this->administradora)
        ->from(route('administracion.staff.editar', $this->activa))
        ->post(route('administracion.staff.restablecer-contrasena', $this->activa))
        ->assertRedirect(route('administracion.staff.editar', $this->activa))
        ->assertSessionHas('aviso.tipo', 'exito');
    $this->actingAs($this->administradora)
        ->post(route('administracion.staff.restablecer-contrasena', $this->activa))
        ->assertSessionHas('aviso.tipo', 'exito');

    Notification::assertSentToTimes($this->activa, ResetPassword::class, 2);
    expect(DB::table('password_reset_tokens')->where('email', $this->activa->email)->count())->toBe(1);

    $registros = RegistroAuditoria::all();
    expect($registros->pluck('accion')->unique()->all())->toBe(['contrasena.restablecimiento_enviado'])
        ->and($registros)->toHaveCount(2)
        ->and($registros[0]->campos)->toBeNull();
});

it('rechaza el correo 2 si la cuenta no está activa', function (string $estado) {
    $cuenta = $estado === 'invitado' ? $this->invitado : User::factory()->desactivado()->create();

    $this->actingAs($this->administradora)->post(route('administracion.staff.restablecer-contrasena', $cuenta))
        ->assertForbidden();

    Notification::assertNothingSent();
})->with(['invitado', 'desactivado']);

it('cuenta los correos 2 y los reenvíos juntos en el límite de 30 por hora', function () {
    llenarEnvios($this->administradora, 28);
    $this->actingAs($this->administradora)->post(route('administracion.staff.reenviar-invitacion', $this->invitado))
        ->assertSessionHas('aviso.tipo', 'exito');
    $this->actingAs($this->administradora)->post(route('administracion.staff.restablecer-contrasena', $this->activa))
        ->assertSessionHas('aviso.tipo', 'exito');

    $this->actingAs($this->administradora)->post(route('administracion.staff.restablecer-contrasena', $this->activa))
        ->assertSessionHas('aviso.tipo', 'advertencia')
        ->assertSessionHas('aviso.titulo', 'Espera unos minutos');

    Notification::assertSentToTimes($this->activa, ResetPassword::class, 1);
    expect(RegistroAuditoria::where('accion', 'contrasena.restablecimiento_enviado')->count())->toBe(1);
});

it('con el límite alcanzado no cambia el correo ni el nombre de una invitación', function () {
    llenarEnvios($this->administradora, 30);

    $this->actingAs($this->administradora)
        ->from(route('administracion.staff.editar', $this->invitado))
        ->put(route('administracion.staff.actualizar', $this->invitado), datosDeEdicion($this->invitado, ['nombre' => 'Otro', 'email' => 'otro@example.com']))
        ->assertRedirect(route('administracion.staff.editar', $this->invitado))
        ->assertSessionHas('aviso.tipo', 'advertencia')
        ->assertSessionHasInput('email', 'otro@example.com');

    $fresca = $this->invitado->fresh();
    expect($fresca->email)->toBe($this->invitado->email)
        ->and($fresca->nombre)->toBe($this->invitado->nombre)
        ->and(RegistroAuditoria::exists())->toBeFalse();
    Mail::assertNothingSent();
});

it('un cambio solo de nombre no cuenta en el límite', function () {
    llenarEnvios($this->administradora, 30);

    $this->actingAs($this->administradora)
        ->put(route('administracion.staff.actualizar', $this->invitado), datosDeEdicion($this->invitado, ['nombre' => 'Otro']))
        ->assertSessionHas('aviso.tipo', 'exito');

    expect($this->invitado->fresh()->nombre)->toBe('Otro')
        ->and(RateLimiter::attempts(LimitarEnviosDeLaAdministradora::PREFIJO_DE_LA_CLAVE.$this->administradora->id))->toBe(30);
});

it('niega editar y restablecer a la suplente, al staff y a los padres', function (string $quien) {
    $usuario = match ($quien) {
        'suplente' => Suplencia::factory()->vigente()->create()->user,
        'staff' => User::factory()->staff()->create(),
        'padre' => User::factory()->padre()->create(),
    };

    $this->actingAs($usuario)->get(route('administracion.staff.editar', $this->activa))->assertForbidden();
    $this->actingAs($usuario)->put(route('administracion.staff.actualizar', $this->activa), datosDeEdicion($this->activa, ['nombre' => 'X']))->assertForbidden();
    $this->actingAs($usuario)->post(route('administracion.staff.restablecer-contrasena', $this->activa))->assertForbidden();

    expect($this->activa->fresh()->nombre)->toBe('Carlos');
    Notification::assertNothingSent();
})->with(['suplente', 'staff', 'padre']);

it('manda a iniciar sesión sin sesión', function () {
    $this->get(route('administracion.staff.editar', $this->activa))->assertRedirect(route('login'));
    $this->put(route('administracion.staff.actualizar', $this->activa), datosDeEdicion($this->activa))->assertRedirect(route('login'));
    $this->post(route('administracion.staff.restablecer-contrasena', $this->activa))->assertRedirect(route('login'));
});

it('responde 404 con una cuenta que no es staff', function (string $rol) {
    $cuenta = User::factory()->{$rol}()->create();

    $this->actingAs($this->administradora)->get(route('administracion.staff.editar', $cuenta))->assertNotFound();
    $this->actingAs($this->administradora)->put(route('administracion.staff.actualizar', $cuenta), datosDeEdicion($cuenta))->assertNotFound();
    $this->actingAs($this->administradora)->post(route('administracion.staff.restablecer-contrasena', $cuenta))->assertNotFound();
})->with(['administradora', 'padre']);
