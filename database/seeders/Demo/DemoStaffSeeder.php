<?php

namespace Database\Seeders\Demo;

use App\Enums\EstadoCuentaStaff;
use App\Enums\Rol;
use App\Models\InvitacionStaff;
use App\Models\Suplencia;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Escenario demo de la 003 (research §11): las 4 cuentas de staff de DemoUsuariosSeeder ya están
 * activas. Este seeder agrega una suplencia vigente para la primera, desactiva la última y crea una
 * cuenta con la invitación sin aceptar, para mostrar los tres estados de la lista.
 *
 * El token de la invitación es aleatorio y no se muestra: para probar la activación se usa
 * "Reenviar invitación" y se abre el correo en Mailpit.
 */
class DemoStaffSeeder extends Seeder
{
    public function run(): void
    {
        $administradora = User::query()->where('rol', Rol::Administradora)->firstOrFail();
        $staff = User::query()->where('rol', Rol::Staff)->orderBy('id')->get();

        Suplencia::factory()->create([
            'user_id' => $staff->first()?->id,
            'otorgada_por' => $administradora->id,
            'inicio' => now()->subDay()->startOfHour(),
            'fin' => now()->addDays(14)->startOfHour(),
        ]);

        $staff->last()?->forceFill(['estado_staff' => EstadoCuentaStaff::Desactivada, 'desactivada_en' => now()->subDays(3)])->save();

        InvitacionStaff::factory()->create([
            'user_id' => User::factory()->invitado(),
            'token_hash' => InvitacionStaff::huella(Str::random(64)),
            'enviada_por' => $administradora->id,
        ]);
    }
}
