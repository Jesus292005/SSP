<?php

namespace App\Models;

use App\Enums\EstadoSuplencia;
use Carbon\CarbonInterface;
use Database\Factories\SuplenciaFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Periodo en que una persona de staff tiene permisos de suplente (data-model.md, "suplencias").
 *
 * No se edita: solo se revoca. Su estado se calcula con las fechas, así que empieza y termina
 * sola, sin tareas programadas (research §7).
 *
 * @property int $id
 * @property int $user_id
 * @property CarbonInterface $inicio
 * @property CarbonInterface $fin
 * @property int $otorgada_por
 * @property CarbonInterface|null $revocada_en
 * @property int|null $revocada_por
 * @property-read User $user
 * @property-read User $otorgadaPor
 * @property-read User|null $revocadaPor
 */
class Suplencia extends Model
{
    /** @use HasFactory<SuplenciaFactory> */
    use HasFactory;

    protected $table = 'suplencias';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'inicio',
        'fin',
        'otorgada_por',
        'revocada_en',
        'revocada_por',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'inicio' => 'datetime',
            'fin' => 'datetime',
            'revocada_en' => 'datetime',
        ];
    }

    /**
     * Estado calculado, en el orden de data-model.md: revocada, vencida, programada y vigente.
     * El fin es exclusivo: en ese instante ya venció.
     */
    public function estado(): EstadoSuplencia
    {
        $ahora = now();

        return match (true) {
            $this->revocada_en !== null => EstadoSuplencia::Revocada,
            $this->fin->lessThanOrEqualTo($ahora) => EstadoSuplencia::Vencida,
            $this->inicio->greaterThan($ahora) => EstadoSuplencia::Programada,
            default => EstadoSuplencia::Vigente,
        };
    }

    /**
     * Texto del periodo para la pantalla, en la zona de la aplicación: "Del 12 ago 2026, 18:40 al …".
     */
    public function periodoParaMostrar(): string
    {
        return 'Del '.$this->inicioParaMostrar().' al '.$this->finParaMostrar();
    }

    /**
     * Inicio en español, para la tarjeta y el correo 10 ("12 ago 2026, 18:40").
     */
    public function inicioParaMostrar(): string
    {
        return $this->fechaParaMostrar($this->inicio);
    }

    /**
     * Fin en español, para la tarjeta y el correo 10.
     */
    public function finParaMostrar(): string
    {
        return $this->fechaParaMostrar($this->fin);
    }

    /**
     * Suplencias sin revocar con inicio <= ahora < fin.
     *
     * @param  Builder<Suplencia>  $query
     */
    #[Scope]
    protected function vigentes(Builder $query): void
    {
        $ahora = now();

        $query->whereNull('revocada_en')
            ->where('inicio', '<=', $ahora)
            ->where('fin', '>', $ahora);
    }

    /**
     * Suplencias sin revocar que todavía no vencen (programadas o vigentes).
     *
     * @param  Builder<Suplencia>  $query
     */
    #[Scope]
    protected function programadasOVigentes(Builder $query): void
    {
        $query->whereNull('revocada_en')->where('fin', '>', now());
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function otorgadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'otorgada_por');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function revocadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revocada_por');
    }

    /**
     * Fecha corta en español sin el punto de la abreviatura ("12 ago 2026, 18:40").
     */
    private function fechaParaMostrar(CarbonInterface $fecha): string
    {
        return str_replace('.', '', $fecha->translatedFormat('j M Y, H:i'));
    }
}
