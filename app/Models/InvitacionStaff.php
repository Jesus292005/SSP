<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\InvitacionStaffFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Invitación de staff: enlace de un solo uso que vence en 7 días (data-model.md, "invitaciones_staff").
 *
 * Solo se guarda la huella del token. Las acciones InvitarStaff y ReenviarInvitacion la crean.
 *
 * @property int $id
 * @property int $user_id
 * @property string $token_hash
 * @property CarbonInterface $expira_en
 * @property CarbonInterface|null $usada_en
 * @property int $enviada_por
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 * @property-read User $user
 * @property-read User $enviadaPor
 */
class InvitacionStaff extends Model
{
    /** @use HasFactory<InvitacionStaffFactory> */
    use HasFactory;

    protected $table = 'invitaciones_staff';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'token_hash',
        'expira_en',
        'usada_en',
        'enviada_por',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expira_en' => 'datetime',
            'usada_en' => 'datetime',
        ];
    }

    /**
     * Huella con la que se guarda y se busca un token. El token nunca se guarda (FR-004).
     */
    public static function huella(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Si ya pasó su fecha de vencimiento.
     */
    public function estaVencida(): bool
    {
        return $this->expira_en->lessThanOrEqualTo(now());
    }

    /**
     * Vencimiento para el correo 3, en español y sin el punto de la abreviatura ("25 dic 2026, 18:40").
     */
    public function expiraEnParaMostrar(): string
    {
        return str_replace('.', '', $this->expira_en->translatedFormat('j M Y, H:i'));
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
    public function enviadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enviada_por');
    }
}
