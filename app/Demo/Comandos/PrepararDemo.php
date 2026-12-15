<?php

namespace App\Demo\Comandos;

use App\Models\User;
use Illuminate\Console\Command;
use Throwable;

/**
 * Prepara el escenario demo desde cero (FR-038). Ver contracts/modo-demo-y-comandos.md.
 *
 * Vive fuera de app/Console/Commands para que Laravel no lo descubra solo: lo registra
 * DemoServiceProvider únicamente cuando el modo demo está activo (FR-037).
 */
class PrepararDemo extends Command
{
    protected $signature = 'demo:preparar {--force : No pedir confirmación}';

    protected $description = 'Borra la base de datos y carga el escenario demo (solo en local)';

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('Se borrará toda la base de datos. ¿Continuar?')) {
            $this->components->warn('No se hizo ningún cambio.');

            return self::FAILURE;
        }

        try {
            $this->call('migrate:fresh', ['--force' => true]);

            /** @var list<class-string> $seeders */
            $seeders = config('demo.seeders', []);

            foreach ($seeders as $seeder) {
                $this->call('db:seed', ['--class' => $seeder, '--force' => true]);
            }
        } catch (Throwable $error) {
            $this->components->error('No se pudo preparar el escenario. La base puede haber quedado a medias: vuelve a ejecutar demo:preparar.');

            return self::FAILURE;
        }

        $this->mostrarUsuarios();
        $this->components->info('Escenario listo. Entra en /demo/entrar-como');

        return self::SUCCESS;
    }

    private function mostrarUsuarios(): void
    {
        $this->table(
            ['Rol', 'Nombre', 'Correo'],
            User::query()->orderBy('rol')->orderBy('apellido_paterno')->get()
                ->map(fn (User $usuario): array => [$usuario->rol->value, $usuario->nombreCompleto(), $usuario->email])
                ->all(),
        );
    }
}
