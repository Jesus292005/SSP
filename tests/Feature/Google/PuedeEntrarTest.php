<?php

use App\Models\InvitacionStaff;
use App\Models\User;
use Database\Factories\InvitacionStaffFactory;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;

// Una sola regla decide quién puede entrar (004, FR-034 y FR-035).

dataset('staff no activo', ['desactivado', 'invitado']);

it('permite entrar a todos menos al staff no activo', function (string $estado, bool $puede) {
    expect(User::factory()->{$estado}()->create()->puedeEntrar())->toBe($puede);
})->with([
    ['administradora', true], ['padre', true], ['staff', true], ['invitado', false], ['desactivado', false],
]);

it('no deja entrar con la contraseña correcta al staff no activo', function (string $estado) {
    $cuenta = User::factory()->{$estado}()->create(['password' => 'password']);

    $this->post(route('login.store'), ['email' => $cuenta->email, 'password' => 'password'])->assertSessionHasErrors('email');

    $this->assertGuest();
})->with('staff no activo');

it('no acepta un enlace del correo 2 pedido antes de desactivar la cuenta', function (string $estado) {
    $cuenta = User::factory()->{$estado}()->create();
    $token = Password::broker()->createToken($cuenta);
    $correo = Crypt::encryptString($cuenta->email);

    $this->get(route('password.reset', ['token' => $token, 'cuenta' => $correo]))->assertSee('El enlace venció o ya se usó');
    $this->post(route('password.update'), [
        'token' => $token, 'email' => $cuenta->email, 'password' => 'una-contrasena-segura', 'password_confirmation' => 'una-contrasena-segura',
    ])->assertSee('El enlace venció o ya se usó');

    expect($cuenta->fresh()->password)->toBe($cuenta->password);
})->with('staff no activo');

it('niega las páginas de staff a una sesión de una cuenta no activa', function (string $estado) {
    $this->actingAs(User::factory()->{$estado}()->create())->get(route('staff.inicio'))->assertForbidden();
})->with('staff no activo');

it('no deja guardar en el navegador la activación ni el enlace del correo 2', function () {
    $invitacion = InvitacionStaff::factory()->create();
    $activar = $this->get(URL::temporarySignedRoute('staff.activar', $invitacion->expira_en, ['token' => InvitacionStaffFactory::TOKEN]));
    $contrasena = $this->get(route('password.reset', ['token' => 'x']));

    expect($activar->headers->get('Cache-Control'))->toContain('no-store')
        ->and($contrasena->headers->get('Cache-Control'))->toContain('no-store');
});
