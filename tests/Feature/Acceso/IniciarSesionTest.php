<?php

use App\Enums\Rol;
use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

// Historia 1 de la 002: iniciar sesión con correo y contraseña (escenarios 1 a 4, 7 y 8;
// FR-001 a FR-005, FR-009 y FR-010). La contraseña de las factories es "password".

it('muestra la pantalla de iniciar sesión sin "Recordarme" y con sus enlaces', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Iniciar sesión')
        ->assertSee('name="email"', false)
        ->assertSee('autocomplete="current-password"', false)
        ->assertSee('href="'.route('password.request').'"', false)
        ->assertSee('href="'.route('registro').'"', false)
        ->assertDontSee('name="remember"', false)
        ->assertSeeInOrder(['name="password"', 'Continuar con Google'], false);
});

it('lleva a cada rol a su página inicial y registra el inicio de sesión', function (Rol $rol, string $inicio) {
    $usuario = User::factory()->{$rol->value}()->create();

    $this->post(route('login.store'), ['email' => $usuario->email, 'password' => 'password'])
        ->assertRedirect(route($inicio));

    $this->assertAuthenticatedAs($usuario);

    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe('sesion.iniciada')
        ->and($registro->user_id)->toBe($usuario->id)
        ->and($registro->campos)->toBe(['origen' => 'contrasena']);
})->with([
    'administradora' => [Rol::Administradora, 'administracion.inicio'],
    'staff' => [Rol::Staff, 'staff.inicio'],
    'padre' => [Rol::Padre, 'familias.inicio'],
]);

it('regenera el identificador de sesión al iniciar sesión', function () {
    $usuario = User::factory()->padre()->create();
    $this->get(route('login'));
    $sesionAntes = session()->getId();

    $this->post(route('login.store'), ['email' => $usuario->email, 'password' => 'password']);

    expect(session()->getId())->not->toBe($sesionAntes);
});

it('acepta el correo con mayúsculas y espacios', function () {
    $usuario = User::factory()->padre()->create(['email' => 'laura.castro@example.com']);

    $this->post(route('login.store'), ['email' => '  Laura.Castro@Example.COM ', 'password' => 'password'])
        ->assertRedirect(route('familias.inicio'));

    $this->assertAuthenticatedAs($usuario);
});

it('regresa a la página que la persona intentaba abrir', function () {
    $usuario = User::factory()->padre()->create();

    $this->get(route('familias.inicio'))->assertRedirect(route('login'));

    $this->post(route('login.store'), ['email' => $usuario->email, 'password' => 'password'])
        ->assertRedirect(route('familias.inicio'));
});

it('lleva a su propio inicio a quien intentaba abrir una página de otro rol', function () {
    $usuario = User::factory()->staff()->create();

    $this->get(route('administracion.inicio'))->assertRedirect(route('login'));

    $this->post(route('login.store'), ['email' => $usuario->email, 'password' => 'password'])
        ->assertRedirect(route('staff.inicio'));
});

it('responde igual con un correo inexistente, una contraseña incorrecta o una cuenta sin contraseña', function (string $caso) {
    $usuario = match ($caso) {
        'sin contraseña' => User::factory()->administradora()->sinContrasena()->create(),
        default => User::factory()->padre()->create(),
    };

    $datos = match ($caso) {
        'correo inexistente' => ['email' => 'nadie@example.com', 'password' => 'password'],
        'contraseña incorrecta' => ['email' => $usuario->email, 'password' => 'otra-contrasena'],
        'sin contraseña' => ['email' => $usuario->email, 'password' => 'password'],
    };

    $this->from(route('login'))
        ->post(route('login.store'), $datos)
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => 'El correo o la contraseña no son correctos.'])
        ->assertSessionHasInput('email', $datos['email']);

    $this->assertGuest();
})->with(['correo inexistente', 'contraseña incorrecta', 'sin contraseña']);

it('registra el intento fallido ligado a la cuenta cuando el correo existe', function () {
    $usuario = User::factory()->padre()->create();

    $this->post(route('login.store'), ['email' => $usuario->email, 'password' => 'otra-contrasena']);

    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe('sesion.fallida')
        ->and($registro->user_id)->toBe($usuario->id)
        ->and($registro->campos)->toBeNull();
});

it('registra el intento fallido sin cuenta y sin guardar el correo escrito', function () {
    $this->post(route('login.store'), ['email' => 'secreto@example.com', 'password' => 'otra-contrasena']);

    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe('sesion.fallida')
        ->and($registro->user_id)->toBeNull()
        ->and($registro->campos)->toBeNull()
        ->and(json_encode($registro->getAttributes()))->not->toContain('secreto');
});

it('rechaza el sexto intento en un minuto sin revisar la contraseña e indica la espera', function () {
    $usuario = User::factory()->padre()->create();

    foreach (range(1, 5) as $intento) {
        $this->post(route('login.store'), ['email' => $usuario->email, 'password' => 'otra-contrasena']);
    }

    $this->from(route('login'))
        ->post(route('login.store'), ['email' => $usuario->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toStartWith('Demasiados intentos. Intenta de nuevo en');
    $this->assertGuest();
    expect(RegistroAuditoria::where('accion', 'sesion.fallida')->count())->toBe(5);
});

it('no crea la cookie "recordarme" aunque la petición traiga remember=1', function () {
    $usuario = User::factory()->padre()->create();

    $this->post(route('login.store'), ['email' => $usuario->email, 'password' => 'password', 'remember' => '1'])
        ->assertRedirect(route('familias.inicio'))
        ->assertCookieMissing(Auth::guard('web')->getRecallerName());

    $this->assertAuthenticatedAs($usuario);
});

it('compara contra un hash de relleno cuando el correo no existe o la cuenta no tiene contraseña', function (string $caso) {
    $correo = $caso === 'sin contraseña'
        ? User::factory()->administradora()->sinContrasena()->create()->email
        : 'nadie@example.com';

    $this->post(route('login.store'), ['email' => $correo, 'password' => 'otra-contrasena']);

    expect(Cache::get('iniciar-sesion.hash-de-relleno'))->toBeString()->toStartWith('$2y$');
})->with(['correo inexistente', 'sin contraseña']);

it('registra una sola vez cada bloqueo del límite de intentos, ligado a la cuenta', function () {
    $usuario = User::factory()->padre()->create();
    $intentar = fn () => $this->post(route('login.store'), ['email' => $usuario->email, 'password' => 'otra-contrasena']);

    foreach (range(1, 5) as $intento) {
        $intentar();
    }
    expect(RegistroAuditoria::where('accion', 'sesion.bloqueada')->count())->toBe(0);

    $intentar();
    $intentar();

    $registro = RegistroAuditoria::where('accion', 'sesion.bloqueada')->sole();
    expect($registro->user_id)->toBe($usuario->id)
        ->and($registro->campos)->toBeNull();

    // Un bloqueo nuevo, después de que vence el anterior, se registra otra vez.
    $this->travel(61)->seconds();
    foreach (range(1, 6) as $intento) {
        $intentar();
    }
    expect(RegistroAuditoria::where('accion', 'sesion.bloqueada')->count())->toBe(2);
});

it('registra el bloqueo sin cuenta y sin guardar el correo escrito', function () {
    foreach (range(1, 6) as $intento) {
        $this->post(route('login.store'), ['email' => 'secreto@example.com', 'password' => 'otra-contrasena']);
    }

    $registro = RegistroAuditoria::where('accion', 'sesion.bloqueada')->sole();
    expect($registro->user_id)->toBeNull()
        ->and($registro->campos)->toBeNull()
        ->and(json_encode($registro->getAttributes()))->not->toContain('secreto');
});

it('lleva a su página inicial a quien ya tiene sesión y abre iniciar sesión', function () {
    $this->actingAs(User::factory()->administradora()->create())
        ->get(route('login'))
        ->assertRedirect(route('administracion.inicio'));
});

it('muestra la franja "Modo demo" solo con el modo demo activo', function () {
    $this->get(route('login'))->assertDontSee('data-aviso-modo-demo', false);

    $this->arrancarCon('local', true);

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('data-aviso-modo-demo', false)
        ->assertSee('href="'.route('demo.selector').'"', false);
});
