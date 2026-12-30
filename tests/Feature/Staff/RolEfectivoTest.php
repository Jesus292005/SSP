<?php

use App\Acciones\RegistrarEnAuditoria;
use App\Enums\RolEfectivo;
use App\Models\Suplencia;
use App\Models\User;

// Rol efectivo (FR-023, FR-024, FR-028 y FR-033; research §1 y §2; contracts/rol-efectivo.md).
// La opción "Staff" del menú se prueba en ListaDeStaffTest.

function suplenteCon(string $estado): User
{
    $persona = User::factory()->staff()->create();
    Suplencia::factory()->{$estado}()->create(['user_id' => $persona->id]);

    return $persona;
}

it('calcula el rol efectivo de cada cuenta', function () {
    expect(User::factory()->administradora()->create()->rolEfectivo())->toBe(RolEfectivo::Administradora)
        ->and(User::factory()->staff()->create()->rolEfectivo())->toBe(RolEfectivo::Staff)
        ->and(User::factory()->padre()->create()->rolEfectivo())->toBe(RolEfectivo::Padre)
        ->and(suplenteCon('vigente')->rolEfectivo())->toBe(RolEfectivo::Suplente);
});

it('deja a la suplente vigente entrar a administración y a staff, pero no a familias', function () {
    $suplente = suplenteCon('vigente');

    $this->actingAs($suplente)->get(route('administracion.inicio'))->assertOk();
    $this->actingAs($suplente)->get(route('staff.inicio'))->assertOk();
    $this->actingAs($suplente)->get(route('familias.inicio'))->assertForbidden();
});

it('no da permisos de suplente con una suplencia programada, vencida o revocada', function (string $estado) {
    $persona = suplenteCon($estado);

    expect($persona->rolEfectivo())->toBe(RolEfectivo::Staff);
    $this->actingAs($persona)->get(route('administracion.inicio'))->assertForbidden();
    $this->actingAs($persona)->get(route('staff.inicio'))->assertOk();
})->with(['programada', 'vencida', 'revocada']);

it('no trata como suplente a una cuenta desactivada aunque tenga una suplencia vigente', function () {
    $persona = User::factory()->desactivado()->create();
    Suplencia::factory()->vigente()->create(['user_id' => $persona->id]);

    expect($persona->rolEfectivo())->toBe(RolEfectivo::Staff);
});

it('lleva a la suplente vigente a administración al iniciar sesión', function () {
    $suplente = suplenteCon('vigente');

    $this->post(route('login.store'), ['email' => $suplente->email, 'password' => 'password'])
        ->assertRedirect(route('administracion.inicio'));
});

it('regresa a la suplente a la página de administración que intentaba abrir', function () {
    $suplente = suplenteCon('vigente');

    $this->get(route('administracion.inicio'))->assertRedirect(route('login'));

    $this->post(route('login.store'), ['email' => $suplente->email, 'password' => 'password'])
        ->assertRedirect(route('administracion.inicio'));
});

it('lleva a su inicio de staff a quien intentaba abrir administración con una suplencia programada', function () {
    $persona = suplenteCon('programada');

    $this->get(route('administracion.inicio'))->assertRedirect(route('login'));

    $this->post(route('login.store'), ['email' => $persona->email, 'password' => 'password'])
        ->assertRedirect(route('staff.inicio'));
});

it('muestra "Suplente" en el pie del menú solo durante la suplencia vigente', function () {
    $suplente = suplenteCon('vigente');

    $this->actingAs($suplente)->get(route('administracion.inicio'))
        ->assertSee('Suplente')
        ->assertSee('FIAD · UABC');

    $staff = suplenteCon('programada');

    $this->actingAs($staff)->get(route('staff.inicio'))
        ->assertDontSee('Suplente');
});

it('pierde los permisos de suplente al vencer, sin cerrar la sesión', function () {
    $suplente = User::factory()->staff()->create();
    $suplencia = Suplencia::factory()->create([
        'user_id' => $suplente->id,
        'inicio' => now()->subHour(),
        'fin' => now()->addMinutes(30),
    ]);

    $this->actingAs($suplente)->get(route('administracion.inicio'))->assertOk();

    $this->travelTo($suplencia->fin);

    $this->get(route('administracion.inicio'))->assertForbidden();
    $this->get(route('staff.inicio'))->assertOk();
});

it('obtiene los permisos de suplente al empezar la suplencia, sin volver a iniciar sesión', function () {
    $persona = User::factory()->staff()->create();
    $suplencia = Suplencia::factory()->create([
        'user_id' => $persona->id,
        'inicio' => now()->addMinutes(10),
        'fin' => now()->addDay(),
    ]);

    $this->actingAs($persona)->get(route('administracion.inicio'))->assertForbidden();

    $this->travelTo($suplencia->inicio);

    $this->get(route('administracion.inicio'))->assertOk();
});

it('guarda "suplente" como rol efectivo en la auditoría solo durante la suplencia', function () {
    $suplente = User::factory()->staff()->create();
    $suplencia = Suplencia::factory()->create([
        'user_id' => $suplente->id,
        'inicio' => now()->subHour(),
        'fin' => now()->addHour(),
    ]);
    $auditoria = app(RegistrarEnAuditoria::class);

    $durante = $auditoria->ejecutar('cuenta.editada', $suplente, [], $suplente);
    $this->travelTo($suplencia->fin);
    $despues = $auditoria->ejecutar('cuenta.editada', $suplente, [], $suplente);

    expect($durante->rol_efectivo)->toBe('suplente')
        ->and($despues->rol_efectivo)->toBe('staff');
});
