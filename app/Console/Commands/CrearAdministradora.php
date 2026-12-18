<?php

namespace App\Console\Commands;

use App\Acciones\CrearCuentaDeAdministradora;
use App\Excepciones\AdministradoraYaExiste;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Crea la cuenta de la administradora al instalar el sistema (002, historia 5;
 * contracts/correos-y-comando.md). Existe en todos los entornos y no forma parte del modo demo.
 * El correo solo se muestra en la consola de quien instala; nunca se escribe en el log.
 */
class CrearAdministradora extends Command
{
    /**
     * @var string
     */
    protected $signature = 'administradora:crear
        {--nombre= : Nombre(s)}
        {--apellido-paterno= : Apellido paterno}
        {--apellido-materno= : Apellido materno (opcional)}
        {--correo= : Correo electrónico}';

    /**
     * @var string
     */
    protected $description = 'Crea la única cuenta de administradora y le envía un enlace para crear su contraseña';

    public function handle(CrearCuentaDeAdministradora $crearCuentaDeAdministradora): int
    {
        $datos = [
            'nombre' => $this->opcionOPregunta('nombre', 'Nombre(s)'),
            'apellido_paterno' => $this->opcionOPregunta('apellido-paterno', 'Apellido paterno'),
            'apellido_materno' => $this->opcionOPregunta('apellido-materno', 'Apellido materno (opcional)') ?: null,
            'email' => Str::lower(trim((string) $this->opcionOPregunta('correo', 'Correo electrónico'))),
        ];

        // Reglas de data-model.md, columna "Comando".
        $validador = Validator::make($datos, [
            'nombre' => ['required', 'string', 'max:100'],
            'apellido_paterno' => ['required', 'string', 'max:100'],
            'apellido_materno' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
        ], [
            'email.unique' => 'Ya existe una cuenta con este correo.',
        ]);

        if ($validador->fails()) {
            $this->error('No se creó la cuenta. Revisa los datos:');
            foreach ($validador->errors()->all() as $mensaje) {
                $this->line("  - {$mensaje}");
            }

            return self::FAILURE;
        }

        /** @var array{nombre: string, apellido_paterno: string, apellido_materno: string|null, email: string} $validados */
        $validados = $validador->validated();

        try {
            $crearCuentaDeAdministradora->ejecutar($validados);
        } catch (AdministradoraYaExiste $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        } catch (TransportExceptionInterface) {
            $this->warn('La cuenta se creó, pero no se pudo enviar el correo. La encargada puede usar «¿Olvidaste tu contraseña?» con su correo.');

            return self::SUCCESS;
        }

        $this->info("Se creó la cuenta de la administradora. Le enviamos a {$validados['email']} un enlace para crear su contraseña; vence en 60 minutos.");

        return self::SUCCESS;
    }

    /**
     * Toma el valor de la opción o, si no llegó y la consola es interactiva, lo pregunta.
     */
    private function opcionOPregunta(string $opcion, string $pregunta): ?string
    {
        $valor = $this->option($opcion);

        if (is_string($valor)) {
            return trim($valor);
        }

        if (! $this->input->isInteractive()) {
            return null;
        }

        $respuesta = $this->ask($pregunta);

        return is_string($respuesta) ? trim($respuesta) : null;
    }
}
