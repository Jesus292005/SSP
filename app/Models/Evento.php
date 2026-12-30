<?php

namespace App\Models;

use App\Enums\EstadoEvento;
use Carbon\CarbonInterface;
use Database\Factories\EventoFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/**
 * Taller de un solo día (007; data-model.md, "Modelo Evento").
 *
 * Su estado solo lo cambian las acciones (AbrirInscripciones, CancelarEvento y, desde la 009, las de
 * comenzar y finalizar), siempre con la fila bloqueada. Los códigos de entrada y salida son de la 012:
 * van en $hidden y no se muestran ni se auditan (FR-035).
 *
 * @property int $id
 * @property string $nombre
 * @property CarbonInterface $fecha
 * @property string|null $hora_inicio Texto "HH:MM".
 * @property string|null $hora_fin Texto "HH:MM".
 * @property string|null $lugar
 * @property string|null $tematica
 * @property string|null $que_llevar
 * @property int $cupo
 * @property EstadoEvento $estado
 * @property CarbonInterface|null $inscripciones_abiertas_en
 * @property CarbonInterface|null $comenzado_en
 * @property CarbonInterface|null $finalizado_en
 * @property CarbonInterface|null $cancelado_en
 * @property string|null $mensaje_cancelacion
 * @property string $token_entrada
 * @property string $secreto_salida
 * @property int $creado_por
 * @property-read int|null $staff_count
 */
class Evento extends Model
{
    /** @use HasFactory<EventoFactory> */
    use HasFactory;

    protected $table = 'eventos';

    /**
     * Los datos que escribe la administradora. El estado, los momentos y los códigos los ponen las
     * acciones con forceFill().
     *
     * @var list<string>
     */
    protected $fillable = [
        'nombre',
        'fecha',
        'hora_inicio',
        'hora_fin',
        'lugar',
        'tematica',
        'que_llevar',
        'cupo',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'token_entrada',
        'secreto_salida',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'cupo' => 'integer',
            'estado' => EstadoEvento::class,
            'inscripciones_abiertas_en' => 'datetime',
            'comenzado_en' => 'datetime',
            'finalizado_en' => 'datetime',
            'cancelado_en' => 'datetime',
        ];
    }

    /**
     * Nombre automático: "Evento del 27 de noviembre" (FR-003; research §6).
     */
    public static function nombrePorFecha(CarbonInterface $fecha): string
    {
        return 'Evento del '.$fecha->translatedFormat('j \d\e F');
    }

    /**
     * Datos que faltan para abrir inscripciones, con su mensaje por campo (FR-009). Vacío si está listo.
     *
     * @return array<string, string>
     */
    public function datosQueFaltanParaAbrir(): array
    {
        $faltan = $this->datosObligatoriosVacios();

        if ($this->fecha->lessThan(today())) {
            $faltan['fecha'] = 'La fecha no puede haber pasado.';
        }

        return $faltan;
    }

    /**
     * Horario y lugar, que no pueden quedar vacíos fuera del borrador (FR-005).
     *
     * @return array<string, string>
     */
    public function datosObligatoriosVacios(): array
    {
        return array_filter([
            'hora_inicio' => $this->hora_inicio === null ? 'Escribe la hora de inicio para abrir inscripciones.' : null,
            'hora_fin' => $this->hora_fin === null ? 'Escribe la hora de fin para abrir inscripciones.' : null,
            'lugar' => $this->lugar === null ? 'Escribe el lugar para abrir inscripciones.' : null,
        ]);
    }

    /**
     * Cupo menos confirmados, nunca negativo (FR-028).
     */
    public function lugaresDisponibles(int $confirmados): int
    {
        return max(0, $this->cupo - $confirmados);
    }

    public function estaLleno(int $confirmados): bool
    {
        return $confirmados >= $this->cupo;
    }

    public function esDeHoy(): bool
    {
        return $this->fecha->isToday();
    }

    /**
     * "Viernes 27 de noviembre de 2026".
     */
    public function fechaParaMostrar(): string
    {
        return Str::ucfirst($this->fecha->translatedFormat('l j \d\e F \d\e Y'));
    }

    /**
     * "27 nov", para "Eventos asignados" de la lista de staff.
     */
    public function fechaCorta(): string
    {
        return str_replace('.', '', $this->fecha->translatedFormat('j M'));
    }

    /**
     * "09:00 – 13:00" o "Horario por definir".
     */
    public function horarioParaMostrar(): string
    {
        return $this->hora_inicio !== null && $this->hora_fin !== null
            ? $this->hora_inicio.' – '.$this->hora_fin
            : 'Horario por definir';
    }

    public function lugarParaMostrar(): string
    {
        return $this->lugar ?? 'Lugar por definir';
    }

    /**
     * Datos que escribe la administradora, como texto, para comparar y auditar (contracts/auditoria.md).
     *
     * @return array<string, string|int|null>
     */
    public function datosParaAuditar(): array
    {
        return [
            'nombre' => $this->nombre,
            'fecha' => $this->fecha->format('Y-m-d'),
            'hora_inicio' => $this->hora_inicio,
            'hora_fin' => $this->hora_fin,
            'lugar' => $this->lugar,
            'tematica' => $this->tematica,
            'que_llevar' => $this->que_llevar,
            'cupo' => $this->cupo,
        ];
    }

    /**
     * Cuentas de staff asignadas.
     *
     * @return BelongsToMany<User, $this>
     */
    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'evento_staff')->withTimestamps();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    /**
     * Filtro "Próximos y en curso": borrador, inscripciones abiertas y en curso (FR-013). También son
     * los "Eventos asignados" de la lista de staff (FR-023).
     *
     * @param  Builder<Evento>  $query
     */
    #[Scope]
    protected function sinTerminar(Builder $query): void
    {
        $query->whereIn('estado', [EstadoEvento::Borrador, EstadoEvento::InscripcionesAbiertas, EstadoEvento::EnCurso]);
    }

    /**
     * @param  Builder<Evento>  $query
     */
    #[Scope]
    protected function finalizados(Builder $query): void
    {
        $query->where('estado', EstadoEvento::Finalizado);
    }

    /**
     * Eventos que todavía no comienzan y admiten staff nuevo desde "Invitar staff" (FR-024).
     *
     * @param  Builder<Evento>  $query
     */
    #[Scope]
    protected function porComenzar(Builder $query): void
    {
        $query->whereIn('estado', [EstadoEvento::Borrador, EstadoEvento::InscripcionesAbiertas]);
    }

    /**
     * Lo que ven los padres: en curso, o con inscripciones abiertas y fecha de hoy en adelante (FR-027).
     *
     * @param  Builder<Evento>  $query
     */
    #[Scope]
    protected function visiblesParaPadres(Builder $query): void
    {
        $query->where(function (Builder $consulta): void {
            $consulta->where('estado', EstadoEvento::EnCurso)
                ->orWhere(function (Builder $abiertos): void {
                    $abiertos->where('estado', EstadoEvento::InscripcionesAbiertas)
                        ->where('fecha', '>=', today()->format('Y-m-d'));
                });
        });
    }

    /**
     * El staff no ve los borradores (FR-021).
     *
     * @param  Builder<Evento>  $query
     */
    #[Scope]
    protected function visiblesParaStaff(Builder $query): void
    {
        $query->where('estado', '!=', EstadoEvento::Borrador);
    }

    /**
     * En curso, después los próximos por fecha y al final los finalizados y cancelados, del más
     * reciente al más antiguo (FR-014).
     *
     * @param  Builder<Evento>  $query
     */
    #[Scope]
    protected function ordenados(Builder $query): void
    {
        $terminados = [EstadoEvento::Finalizado->value, EstadoEvento::Cancelado->value];

        $query
            ->orderByRaw('CASE WHEN estado = ? THEN 1 WHEN estado IN (?, ?) THEN 3 ELSE 2 END', [EstadoEvento::EnCurso->value, ...$terminados])
            ->orderByRaw('CASE WHEN estado IN (?, ?) THEN NULL ELSE fecha END', $terminados)
            ->orderByDesc('fecha')
            ->orderBy('id');
    }

    /**
     * @return Attribute<string|null, string|null>
     */
    protected function horaInicio(): Attribute
    {
        return $this->horaComoTexto();
    }

    /**
     * @return Attribute<string|null, string|null>
     */
    protected function horaFin(): Attribute
    {
        return $this->horaComoTexto();
    }

    /**
     * MySQL devuelve "09:00:00"; en el sistema las horas son texto "HH:MM" (research §8).
     *
     * @return Attribute<string|null, string|null>
     */
    private function horaComoTexto(): Attribute
    {
        return Attribute::make(
            get: fn (?string $valor): ?string => $valor === null ? null : substr($valor, 0, 5),
            set: fn (?string $valor): ?string => $valor === null ? null : substr($valor, 0, 5).':00',
        );
    }
}
