<?php

use App\Enums\EstadoCuentaStaff;
use App\Enums\Rol;
use App\Enums\RolEfectivo;
use App\Models\Evento;
use App\Models\InvitacionStaff;
use App\Models\RegistroAuditoria;
use App\Models\User;
use Database\Factories\InvitacionStaffFactory;
use Illuminate\Support\Facades\Mail;
use Tests\Fixtures\SeederDePrueba;

// Comando demo:preparar (FR-038, FR-039).

beforeEach(function () {
    $this->arrancarCon('local', true);
    SeederDePrueba::$usuariosAlEjecutarse = null;
});

// migrate:fresh confirma en MySQL la transacción con la que RefreshDatabase aísla cada
// prueba. Se deja la base vacía para que los usuarios del escenario no lleguen a otras pruebas.
afterEach(function () {
    $this->artisan('migrate:fresh')->assertSuccessful();
});

it('deja 1 administradora, 5 staff (003) y 21 padres (uno sin verificar, 002) con correos de ejemplo', function () {
    $this->artisan('demo:preparar', ['--force' => true])
        ->expectsOutputToContain('Escenario listo')
        ->assertSuccessful();

    expect(User::where('rol', Rol::Administradora)->count())->toBe(1)
        ->and(User::where('rol', Rol::Staff)->count())->toBe(5)
        ->and(User::where('rol', Rol::Padre)->count())->toBe(21)
        ->and(User::where('rol', Rol::Padre)->whereNull('email_verified_at')->count())->toBe(1)
        ->and(User::whereNull('telefono')->where('rol', Rol::Padre)->count())->toBe(0)
        ->and(User::count())->toBe(27);

    User::all()->each(function (User $usuario) {
        expect($usuario->email)->toMatch('/@example\.(com|org|net)$/');
    });
});

it('ejecuta los seeders de config/demo.php en orden', function () {
    config(['demo.seeders' => [...config('demo.seeders'), SeederDePrueba::class]]);

    $this->artisan('demo:preparar', ['--force' => true])->assertSuccessful();

    expect(SeederDePrueba::$usuariosAlEjecutarse)->toBe(27);
});

it('muestra los tres estados de staff y una suplente vigente (003)', function () {
    $this->artisan('demo:preparar', ['--force' => true])->assertSuccessful();

    $staff = User::where('rol', Rol::Staff)->orderBy('id')->get();
    expect($staff->countBy(fn (User $cuenta) => $cuenta->estado_staff->value)->all())
        ->toEqual(['activa' => 3, 'desactivada' => 1, 'invitacion_enviada' => 1])
        ->and($staff->first()->rolEfectivo())->toBe(RolEfectivo::Suplente)
        ->and(InvitacionStaff::sole()->user->estado_staff)->toBe(EstadoCuentaStaff::InvitacionEnviada)
        ->and(InvitacionStaff::sole()->token_hash)->not->toBe(InvitacionStaff::huella(InvitacionStaffFactory::TOKEN));
});

it('muestra eventos en los cinco estados, con staff asignado y sin enviar correos (007)', function () {
    Mail::fake();
    $this->artisan('demo:preparar', ['--force' => true])->assertSuccessful();

    expect(Evento::all()->countBy(fn (Evento $evento) => $evento->estado->value)->all())
        ->toEqual(['en_curso' => 1, 'inscripciones_abiertas' => 1, 'borrador' => 2, 'finalizado' => 2, 'cancelado' => 1])
        ->and(Evento::query()->whereHas('staff')->count())->toBe(6)
        ->and(User::where('rol', Rol::Administradora)->count())->toBe(1);
    Mail::assertNothingSent();
});

it('deja registros de auditoría de ejemplo que la administradora puede leer (016)', function () {
    $this->artisan('demo:preparar', ['--force' => true])->assertSuccessful();

    expect(RegistroAuditoria::count())->toBe(13)
        ->and(RegistroAuditoria::where('rol_efectivo', RolEfectivo::Suplente)->count())->toBe(2)
        ->and(RegistroAuditoria::where('created_at', '>', now())->count())->toBe(0);
});

it('pide confirmación sin --force y no cambia nada si se cancela', function () {
    $usuario = User::factory()->create();

    $this->artisan('demo:preparar')
        ->expectsConfirmation('Se borrará toda la base de datos. ¿Continuar?', 'no')
        ->assertFailed();

    expect(User::find($usuario->id))->not->toBeNull();
});
