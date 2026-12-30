<?php

use App\Enums\MotivoDeRechazoConGoogle;
use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Tests\Fixtures\GoogleSimulado;

// Vincular una cuenta cuyo correo nunca se verificó (004, FR-014a): pudo crearla otra persona.

it('anula la contraseña, las sesiones y el enlace de recuperación, y verifica el correo', function () {
    $cuenta = User::factory()->padre()->unverified()->create();
    $token = Password::broker()->createToken($cuenta);
    DB::table('sessions')->insert(['id' => 'otra-sesion', 'user_id' => $cuenta->id, 'payload' => '', 'last_activity' => now()->timestamp]);

    GoogleSimulado::regresar($cuenta->email)
        ->assertRedirect(route('familias.inicio'))
        ->assertSessionHas('aviso.titulo', 'Vinculamos tu cuenta con Google');

    $despues = $cuenta->fresh();
    expect($despues->tieneContrasena())->toBeFalse()
        ->and($despues->hasVerifiedEmail())->toBeTrue()
        ->and($despues->remember_token)->not->toBe($cuenta->remember_token)
        ->and(Password::broker()->tokenExists($despues, $token))->toBeFalse()
        ->and(DB::table('sessions')->where('id', 'otra-sesion')->exists())->toBeFalse();
    $this->assertAuthenticatedAs($cuenta);

    $registros = RegistroAuditoria::orderBy('id')->get();
    expect($registros->pluck('accion')->all())->toBe(['google.vinculado', 'contrasena.anulada', 'correo.verificado', 'sesion.iniciada'])
        ->and($registros[0]->campos)->toBeNull()
        ->and($registros[1]->campos)->toBe(['motivo' => 'correo_sin_verificar', 'sesiones_cerradas' => 1])
        ->and($registros[2]->campos)->toBe(['origen' => 'google']);
});

it('no entra a una cuenta por su correo pendiente de confirmar', function () {
    $cuenta = User::factory()->padre()->conCorreoPendiente('pendiente@example.com')->create();

    GoogleSimulado::regresar('pendiente@example.com')
        ->assertSessionHas('rechazo_google', MotivoDeRechazoConGoogle::SinCuenta->value);

    $this->assertGuest();
    expect($cuenta->fresh()->tieneGoogle())->toBeFalse();
});
