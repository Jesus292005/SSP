<?php

namespace App\Acciones;

use App\Enums\EstadoCuentaStaff;
use App\Enums\EstadoEvento;
use App\Jobs\EnviarCorreoACuentas;
use App\Mail\AsignacionAUnEvento;
use App\Mail\CambioEnElEvento;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Guarda los datos y el staff de un borrador o de un evento con inscripciones abiertas (007, historias
 * 1, 2 y 4; FR-003 a FR-006, FR-009 y FR-030 a FR-034).
 *
 * Con las inscripciones abiertas, si cambian la fecha, el horario o el lugar salen el correo 8, a los
 * padres inscritos y al staff que ya estaba, y el correo 9, a quien se agregó en esta edición. La
 * operación cuenta una sola vez en el límite de envíos (research §4).
 */
class EditarEvento
{
    public function __construct(
        private RegistrarEnAuditoria $registrarEnAuditoria,
        private SincronizarStaffDelEvento $sincronizarStaff,
        private AbrirInscripciones $abrirInscripciones,
        private ContarInscripciones $contarInscripciones,
        private ObtenerPadresInscritos $obtenerPadresInscritos,
        private LimitarEnviosDeLaAdministradora $limitarEnvios,
    ) {}

    /**
     * @param  array{nombre: string|null, fecha: string, hora_inicio: string|null, hora_fin: string|null, lugar: string|null, tematica: string|null, que_llevar: string|null, cupo: int}  $datos
     * @param  list<int>  $staff
     *
     * @throws AuthorizationException si el estado ya no permite editar.
     * @throws ValidationException si el cupo queda por debajo de los confirmados o falta un dato.
     */
    public function ejecutar(User $usuario, Evento $evento, array $datos, array $staff, bool $abrir): Evento
    {
        return DB::transaction(function () use ($usuario, $evento, $datos, $staff, $abrir): Evento {
            $evento = Evento::query()->lockForUpdate()->findOrFail($evento->id);
            $estaAbierto = $evento->estado === EstadoEvento::InscripcionesAbiertas;

            if (! $estaAbierto && $evento->estado !== EstadoEvento::Borrador || $abrir && $estaAbierto) {
                throw new AuthorizationException;
            }

            $anterior = clone $evento;
            $evento->fill($datos);
            $evento->nombre = $this->nombreQueQueda($anterior, $evento, $datos['nombre']);

            $this->revisarCupo($evento);

            if ($estaAbierto && $evento->datosObligatoriosVacios() !== []) {
                // Otra persona abrió las inscripciones mientras se llenaba el formulario.
                throw ValidationException::withMessages($evento->datosObligatoriosVacios());
            }

            $this->guardarYAuditar($usuario, $anterior, $evento);

            $altas = $this->sincronizarStaff->ejecutar($usuario, $evento, $staff);

            if ($abrir) {
                return $this->abrirInscripciones->ejecutar($usuario, $evento);
            }

            if ($estaAbierto) {
                $this->avisar($usuario, $anterior, $evento, $altas->pluck('id')->all());
            }

            return $evento;
        });
    }

    /**
     * El nombre automático sigue a la fecha; el escrito a mano no se toca (research §6).
     */
    private function nombreQueQueda(Evento $anterior, Evento $evento, ?string $recibido): string
    {
        $eraAutomatico = $recibido === $anterior->nombre && $anterior->nombre === Evento::nombrePorFecha($anterior->fecha);

        return $recibido === null || $eraAutomatico ? Evento::nombrePorFecha($evento->fecha) : $recibido;
    }

    private function revisarCupo(Evento $evento): void
    {
        $confirmados = $this->contarInscripciones->ejecutar(collect([$evento]))[$evento->id]['confirmados'];

        if ($evento->cupo < $confirmados) {
            throw ValidationException::withMessages([
                'cupo' => "El cupo no puede ser menor que los menores confirmados ({$confirmados}).",
            ]);
        }
    }

    /**
     * Guardar sin cambios no deja registro (contracts/auditoria.md).
     */
    private function guardarYAuditar(User $usuario, Evento $anterior, Evento $evento): void
    {
        $antes = $anterior->datosParaAuditar();
        $cambios = [];

        foreach ($evento->datosParaAuditar() as $campo => $valor) {
            if ($valor !== $antes[$campo]) {
                $cambios[$campo] = ['antes' => $antes[$campo], 'despues' => $valor];
            }
        }

        if ($cambios === []) {
            return;
        }

        $evento->save();
        $this->registrarEnAuditoria->ejecutar('evento.editado', $evento, $cambios, $usuario);
    }

    /**
     * Correos 8 y 9 de un evento con inscripciones abiertas.
     *
     * @param  list<int>  $altas
     */
    private function avisar(User $usuario, Evento $anterior, Evento $evento, array $altas): void
    {
        $cambios = $this->cambiosQueSeAvisan($anterior, $evento);
        $activas = $evento->staff()->where('estado_staff', EstadoCuentaStaff::Activa)->orderBy('users.id')->pluck('users.id');

        $nuevas = $activas->intersect($altas)->values()->all();
        $padres = $cambios === [] ? [] : $this->obtenerPadresInscritos->ejecutar($evento);
        $yaAsignadas = $cambios === [] ? [] : $activas->diff($altas)->values()->all();

        if ($nuevas === [] && $padres === [] && $yaAsignadas === []) {
            return;
        }

        $this->limitarEnvios->ejecutar($usuario, function () use ($evento, $cambios, $nuevas, $padres, $yaAsignadas): void {
            EnviarCorreoACuentas::despuesDeGuardar(new CambioEnElEvento($evento, $cambios, paraStaff: false), $padres);
            EnviarCorreoACuentas::despuesDeGuardar(new CambioEnElEvento($evento, $cambios, paraStaff: true), $yaAsignadas);
            EnviarCorreoACuentas::despuesDeGuardar(new AsignacionAUnEvento($evento), $nuevas);
        });
    }

    /**
     * Fecha, horario y lugar que cambiaron, en texto. El nombre, la temática, qué llevar y el cupo no
     * se avisan.
     *
     * @return list<array{dato: string, antes: string, despues: string}>
     */
    private function cambiosQueSeAvisan(Evento $anterior, Evento $evento): array
    {
        $datos = [
            ['dato' => 'Fecha', 'antes' => $anterior->fechaParaMostrar(), 'despues' => $evento->fechaParaMostrar()],
            ['dato' => 'Horario', 'antes' => $anterior->horarioParaMostrar(), 'despues' => $evento->horarioParaMostrar()],
            ['dato' => 'Lugar', 'antes' => $anterior->lugarParaMostrar(), 'despues' => $evento->lugarParaMostrar()],
        ];

        return array_values(array_filter($datos, fn (array $dato): bool => $dato['antes'] !== $dato['despues']));
    }
}
