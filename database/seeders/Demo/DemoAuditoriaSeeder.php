<?php

namespace Database\Seeders\Demo;

use App\Enums\EstadoCuentaStaff;
use App\Enums\EstadoEvento;
use App\Enums\Rol;
use App\Enums\RolEfectivo;
use App\Models\Evento;
use App\Models\RegistroAuditoria;
use App\Models\Suplencia;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Escenario demo de la 016 (S-06): lo que habrían registrado las cuentas y los eventos de los demás
 * seeders en los últimos días, para que "Auditoría" no aparezca vacía. Usa el factory y no
 * RegistrarEnAuditoria porque necesita fechas pasadas. Va al final: lee lo que crearon los otros.
 */
class DemoAuditoriaSeeder extends Seeder
{
    public function run(): void
    {
        $administradora = User::query()->where('rol', Rol::Administradora)->firstOrFail();
        $suplencia = Suplencia::query()->with('user')->firstOrFail();
        $suplente = $suplencia->user;
        $desactivada = User::query()->where('estado_staff', EstadoCuentaStaff::Desactivada)->firstOrFail();
        $padre = User::query()->where('rol', Rol::Padre)->orderBy('id')->firstOrFail();
        $abierto = Evento::query()->where('estado', EstadoEvento::InscripcionesAbiertas)->firstOrFail();
        $cancelado = Evento::query()->where('estado', EstadoEvento::Cancelado)->firstOrFail();

        $de = fn (User $usuario, ?RolEfectivo $rol = null) => RegistroAuditoria::factory()->de($usuario, $rol);
        $deLaSuplente = $de($suplente, RolEfectivo::Suplente);

        // Del más antiguo al más reciente: la pantalla ordena por id.
        $registros = [
            [9, $de($administradora)->accion('sesion.iniciada', null, ['origen' => 'contrasena'])],
            [9, $de($administradora)->accion('evento.creado', $abierto, $abierto->datosParaAuditar())],
            [8, $de($administradora)->accion('evento.staff_asignado', $abierto, ['user_id' => $suplente->id])],
            [8, $de($administradora)->accion('evento.inscripciones_abiertas', $abierto)],
            [6, $de($padre)->accion('cuenta.creada', $padre, ['rol' => 'padre'])],
            [6, $de($padre)->accion('sesion.iniciada', null, ['origen' => 'registro'])],
            [5, RegistroAuditoria::factory()->accion('sesion.fallida')],
            [5, $de($padre)->accion('cuenta.editada', $padre, ['telefono' => null])],
            [3, $de($administradora)->accion('cuenta.desactivada', $desactivada, ['sesiones_cerradas' => 1])],
            [3, $de($desactivada)->accion('sesion.fallida', null, ['motivo' => 'cuenta_desactivada'])],
            [1, $de($administradora)->accion('suplencia.otorgada', $suplencia, [
                'user_id' => $suplente->id,
                'inicio' => $suplencia->inicio->format('Y-m-d H:i:s'),
                'fin' => $suplencia->fin->format('Y-m-d H:i:s'),
            ])],
            [1, $deLaSuplente->accion('evento.editado', $abierto, ['lugar' => ['antes' => 'E40 Sala B', 'despues' => $abierto->lugar]])],
            [1, $deLaSuplente->accion('evento.cancelado', $cancelado, ['mensaje' => $cancelado->mensaje_cancelacion])],
        ];

        foreach ($registros as $posicion => [$dias, $registro]) {
            $registro->create(['created_at' => now()->subDays($dias)->setTime(9, $posicion * 4)]);
        }
    }
}
