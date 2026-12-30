<?php

namespace App\Models;

use App\Excepciones\RegistroAuditoriaInmutable;
use Database\Factories\RegistroAuditoriaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Registro de la bitácora de auditoría. Solo se crea con App\Acciones\RegistrarEnAuditoria
 * y nunca se modifica ni se borra (FR-032, FR-035).
 *
 * @property int $id
 * @property int|null $user_id
 * @property string|null $rol_efectivo
 * @property string $accion
 * @property string|null $entidad_tipo
 * @property int|null $entidad_id
 * @property array<string, mixed>|null $campos
 * @property string|null $ip
 * @property Carbon $created_at
 * @property-read User|null $usuario
 */
class RegistroAuditoria extends Model
{
    /** @use HasFactory<RegistroAuditoriaFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $table = 'registros_auditoria';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'rol_efectivo',
        'accion',
        'entidad_tipo',
        'entidad_id',
        'campos',
        'ip',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'campos' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new RegistroAuditoriaInmutable;
        });

        static::deleting(function (): never {
            throw new RegistroAuditoriaInmutable;
        });
    }
}
