<?php

namespace Database\Seeders\Demo;

use App\Enums\EstadoCuentaStaff;
use App\Enums\Rol;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Escenario demo de la 007 (S-09): un evento en cada estado, con staff asignado, más un segundo borrador
 * al que le faltan datos y otro finalizado. Las cuentas de staff vienen de DemoStaffSeeder; la primera
 * es la suplente. No envía correos.
 */
class DemoEventosSeeder extends Seeder
{
    public function run(): void
    {
        $administradora = User::query()->where('rol', Rol::Administradora)->firstOrFail();
        $activas = User::query()
            ->where('rol', Rol::Staff)
            ->where('estado_staff', EstadoCuentaStaff::Activa)
            ->orderBy('id')
            ->pluck('id')
            ->all();
        $invitada = User::query()->where('estado_staff', EstadoCuentaStaff::InvitacionEnviada)->value('id');

        $eventos = Evento::factory()->state(['creado_por' => $administradora->id]);
        $mes = today()->startOfMonth()->toImmutable();

        $eventos->enCurso()->create()->staff()->attach($activas);
        $eventos->inscripcionesAbiertas()->create([
            'fecha' => $mes->addMonth()->addDays(24)->format('Y-m-d'),
            'tematica' => "Volcanes de bicarbonato y cohetes de agua.\nTrabajaremos en equipos por edad.",
            'que_llevar' => 'Agua, gorra y ropa que se pueda manchar.',
        ])->staff()->attach([...array_slice($activas, 0, 2), $invitada]);
        $eventos->create([
            'nombre' => 'Taller de robótica',
            'fecha' => $mes->addMonths(2)->addDays(26)->format('Y-m-d'),
        ])->staff()->attach(array_slice($activas, 1, 1));
        $eventos->incompleto()->create(['fecha' => $mes->addMonths(3)->addDays(20)->format('Y-m-d'), 'cupo' => 20]);
        $eventos->finalizado()->create(['fecha' => $mes->subMonth()->addDays(20)->format('Y-m-d')])->staff()->attach($activas);
        $eventos->finalizado()->create(['fecha' => $mes->subMonths(2)->addDays(20)->format('Y-m-d')])->staff()->attach(array_slice($activas, 0, 1));
        $eventos->cancelado()->create([
            'fecha' => $mes->addMonth()->addDays(10)->format('Y-m-d'),
            'mensaje_cancelacion' => "El edificio estará cerrado ese día.\nPronto avisaremos la nueva fecha.",
        ])->staff()->attach(array_slice($activas, 0, 2));
    }
}
