<?php

use App\Enums\MetodoActivacion;
use App\Models\InvitacionStaff;
use App\Models\Suplencia;
use App\Models\User;
use Illuminate\Support\Carbon;

// Historia 2: ver la lista de staff (FR-011 a FR-013; contracts/rutas.md).

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-10-30 12:00:00'));
    $this->administradora = User::factory()->administradora()->create();
});

it('muestra cada cuenta con su etiqueta, su fecha y su método', function () {
    User::factory()->staff()->create([
        'nombre' => 'Ana', 'apellido_paterno' => 'Robles', 'apellido_materno' => 'Ibarra',
        'email' => 'ana.robles@example.com',
        'activada_en' => Carbon::parse('2026-08-12 18:40:00'),
        'metodo_activacion' => MetodoActivacion::Contrasena,
    ]);
    InvitacionStaff::factory()->create([
        'user_id' => User::factory()->invitado()->create(['nombre' => 'Daniel', 'apellido_paterno' => 'Castañeda', 'apellido_materno' => 'Ruiz']),
        'created_at' => Carbon::parse('2026-10-28 10:00:00'),
        'expira_en' => Carbon::parse('2026-11-04 10:00:00'),
    ]);
    User::factory()->desactivado()->create([
        'nombre' => 'Mariana', 'apellido_paterno' => 'Estrada', 'apellido_materno' => 'Gil',
        'desactivada_en' => Carbon::parse('2026-09-03 09:00:00'),
    ]);

    $this->actingAs($this->administradora)->get(route('administracion.staff'))
        ->assertOk()
        ->assertSee('Ana Robles Ibarra')
        ->assertSee('ana.robles@example.com')
        ->assertSee('Activada el 12 ago 2026, 18:40 · con contraseña')
        ->assertSee('Daniel Castañeda Ruiz')
        ->assertSee('Invitación enviada')
        ->assertSee('Enviada el 28 oct 2026 · aún sin activar')
        ->assertDontSee('venció')
        ->assertSee('Mariana Estrada Gil')
        ->assertSee('Desactivada el 3 sep 2026')
        ->assertDontSee('Eventos asignados');
});

it('indica la invitación vencida', function () {
    InvitacionStaff::factory()->vencida()->create();

    $this->actingAs($this->administradora)->get(route('administracion.staff'))
        ->assertSee('aún sin activar · venció');
});

it('ordena por estado y después por apellido paterno', function () {
    User::factory()->desactivado()->create(['apellido_paterno' => 'Alvarado']);
    User::factory()->invitado()->create(['apellido_paterno' => 'Barrera']);
    User::factory()->staff()->create(['apellido_paterno' => 'Zamora']);
    User::factory()->staff()->create(['apellido_paterno' => 'Castro']);
    User::factory()->invitado()->create(['apellido_paterno' => 'Acosta']);

    $this->actingAs($this->administradora)->get(route('administracion.staff'))
        ->assertSeeInOrder(['Castro', 'Zamora', 'Acosta', 'Barrera', 'Alvarado']);
});

it('no muestra a la administradora ni a los padres', function () {
    User::factory()->padre()->create(['apellido_paterno' => 'Padrísimo']);

    $this->actingAs($this->administradora)->get(route('administracion.staff'))
        ->assertDontSee('Padrísimo')
        ->assertDontSee($this->administradora->email);
});

it('muestra el estado vacío con "Invitar staff"', function () {
    $this->actingAs($this->administradora)->get(route('administracion.staff'))
        ->assertSee('Todavía no hay staff')
        ->assertSee('data-componente="estado-vacio"', false)
        ->assertSee('Invitar staff');
});

it('la suplente vigente ve la lista sin "Invitar staff" ni acciones', function () {
    $suplente = Suplencia::factory()->vigente()->create()->user;
    User::factory()->staff()->create(['apellido_paterno' => 'Visible']);

    $this->actingAs($suplente)->get(route('administracion.staff'))
        ->assertOk()
        ->assertSee('Visible')
        ->assertDontSee('Invitar staff')
        ->assertDontSee('action="'.route('administracion.staff'), false);
});

it('niega la lista al staff y a los padres', function (string $rol) {
    $this->actingAs(User::factory()->{$rol}()->create())->get(route('administracion.staff'))
        ->assertForbidden();
})->with(['staff', 'padre']);

it('manda a iniciar sesión sin sesión', function () {
    $this->get(route('administracion.staff'))->assertRedirect(route('login'));
});

it('muestra la opción "Staff" del menú solo a la administradora y a la suplente vigente', function () {
    $enlace = 'href="'.route('administracion.staff').'"';
    $suplente = Suplencia::factory()->vigente()->create()->user;
    $programada = Suplencia::factory()->programada()->create()->user;
    $padre = User::factory()->padre()->create();

    $this->actingAs($this->administradora)->get(route('administracion.inicio'))->assertSee($enlace, false);
    $this->actingAs($suplente)->get(route('administracion.inicio'))->assertSee($enlace, false);
    $this->actingAs($programada)->get(route('staff.inicio'))->assertDontSee($enlace, false);
    $this->actingAs($padre)->get(route('familias.inicio'))->assertDontSee($enlace, false);
});
