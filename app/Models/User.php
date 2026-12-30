<?php

namespace App\Models;

use App\Enums\EstadoCuentaStaff;
use App\Enums\MetodoActivacion;
use App\Enums\Rol;
use App\Enums\RolEfectivo;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Cuenta de una persona del sistema: administradora, staff o padre.
 *
 * La 001 agrega nombre, apellidos y rol; la 002, teléfono y avisos; la 003, el estado de las
 * cuentas de staff. Las demás columnas las agregan las funcionalidades 004 y 005.
 *
 * Implementa MustVerifyEmail, pero solo las rutas de padres exigen el correo verificado
 * (middleware verified): la administradora se crea verificada y el staff lo verifica la 003.
 *
 * @property int $id
 * @property string $nombre
 * @property string $apellido_paterno
 * @property string|null $apellido_materno
 * @property Rol $rol
 * @property EstadoCuentaStaff|null $estado_staff
 * @property CarbonInterface|null $activada_en
 * @property MetodoActivacion|null $metodo_activacion
 * @property CarbonInterface|null $desactivada_en
 * @property string|null $telefono
 * @property bool $recibe_avisos
 * @property string $email
 * @property string|null $correo_pendiente
 * @property CarbonInterface|null $email_verified_at
 * @property string|null $password
 * @property string|null $google_id
 * @property-read InvitacionStaff|null $invitacionVigente
 */
class User extends Authenticatable implements ConDatosPersonales, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'users';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nombre',
        'apellido_paterno',
        'apellido_materno',
        'rol',
        'estado_staff',
        'activada_en',
        'metodo_activacion',
        'desactivada_en',
        'telefono',
        'recibe_avisos',
        'email',
        'password',
    ];

    /**
     * Valores por defecto, iguales a los de la base, para que el modelo los tenga sin recargarse.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'recibe_avisos' => true,
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'correo_pendiente',
        'google_id',
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rol' => Rol::class,
            'estado_staff' => EstadoCuentaStaff::class,
            'activada_en' => 'datetime',
            'metodo_activacion' => MetodoActivacion::class,
            'desactivada_en' => 'datetime',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'recibe_avisos' => 'boolean',
        ];
    }

    /**
     * Datos que la auditoría guarda sin valor (016, FR-019).
     *
     * @return list<string>
     */
    public function camposPersonales(): array
    {
        return ['nombre', 'apellido_paterno', 'apellido_materno', 'telefono', 'email', 'correo_pendiente', 'google_id', 'foto_ruta'];
    }

    /**
     * Nombre y apellidos, sin dobles espacios cuando no hay apellido materno.
     */
    public function nombreCompleto(): string
    {
        $partes = [$this->nombre, $this->apellido_paterno, $this->apellido_materno];

        return implode(' ', array_filter(array_map(
            fn (?string $parte): string => trim((string) $parte),
            $partes,
        )));
    }

    /**
     * Dos iniciales (nombre y apellido paterno) en mayúsculas, seguras con acentos.
     */
    public function iniciales(): string
    {
        $inicial = fn (?string $texto): string => mb_strtoupper(mb_substr(trim((string) $texto), 0, 1));

        return $inicial($this->nombre).$inicial($this->apellido_paterno);
    }

    /**
     * Si la cuenta tiene contraseña. La de la administradora recién creada no tiene (research §11).
     */
    public function tieneContrasena(): bool
    {
        return $this->password !== null && $this->password !== '';
    }

    /**
     * Si la cuenta está vinculada a una cuenta de Google (004).
     */
    public function tieneGoogle(): bool
    {
        return $this->google_id !== null;
    }

    /**
     * Si el estado de la cuenta permite entrar. Es el único lugar que lo decide (004, FR-034): lo
     * usan todas las formas de entrar, el restablecimiento de contraseña y el Gate acceder-como-rol.
     */
    public function puedeEntrar(): bool
    {
        return $this->rol !== Rol::Staff || $this->esStaffActiva();
    }

    /**
     * Si es una cuenta de staff que ya activó su invitación y no está desactivada.
     */
    public function esStaffActiva(): bool
    {
        return $this->rol === Rol::Staff && $this->estado_staff === EstadoCuentaStaff::Activa;
    }

    /**
     * Detalle del estado para la lista de staff, para que la vista no tenga lógica (FR-011).
     */
    public function fechaDeEstadoParaMostrar(): string
    {
        return match ($this->estado_staff) {
            EstadoCuentaStaff::Activa => $this->textoDeActivacion(),
            EstadoCuentaStaff::InvitacionEnviada => $this->textoDeInvitacion(),
            EstadoCuentaStaff::Desactivada => 'Desactivada el '.$this->fechaCorta($this->desactivada_en),
            null => '',
        };
    }

    /**
     * Suplencias de la persona, en cualquier estado.
     *
     * @return HasMany<Suplencia, $this>
     */
    public function suplencias(): HasMany
    {
        return $this->hasMany(Suplencia::class);
    }

    /**
     * Eventos a los que está asignada una cuenta de staff, en cualquier estado (007).
     *
     * @return BelongsToMany<Evento, $this>
     */
    public function eventosAsignados(): BelongsToMany
    {
        return $this->belongsToMany(Evento::class, 'evento_staff')->withTimestamps();
    }

    /**
     * La invitación sin usar más reciente. Solo hay una: al reenviar se borran las anteriores.
     *
     * @return HasOne<InvitacionStaff, $this>
     */
    public function invitacionVigente(): HasOne
    {
        return $this->hasOne(InvitacionStaff::class)->ofMany(
            ['id' => 'max'],
            fn ($query) => $query->whereNull('usada_en'),
        );
    }

    /**
     * Rol con el que la persona actúa en esta petición (research §1; contracts/rol-efectivo.md).
     *
     * Suplente si es staff activa con una suplencia vigente; si no, el equivalente de su rol.
     * Se calcula en cada llamada, sin guardar el resultado, para que la suplencia empiece y
     * termine sola en la petición siguiente (FR-023).
     */
    public function rolEfectivo(): RolEfectivo
    {
        if ($this->esStaffActiva() && $this->suplencias()->vigentes()->exists()) {
            return RolEfectivo::Suplente;
        }

        return RolEfectivo::desde($this->rol);
    }

    /**
     * Correo 2 (recuperar contraseña). Una cuenta de staff que no está activa no lo recibe: una
     * invitación sin aceptar se activa con su propio enlace y una cuenta desactivada no entra
     * (003, research §4; FR-009). "¿Olvidaste tu contraseña?" responde igual de todos modos.
     *
     * @param  string  $token
     */
    public function sendPasswordResetNotification($token): void
    {
        if (! $this->puedeEntrar()) {
            return;
        }

        parent::sendPasswordResetNotification($token);
    }

    /**
     * Correo 1 a la dirección pendiente, con el enlace que la confirma (002, FR-026a). Usa una
     * copia sin guardar de la cuenta: el enlace y el destinatario salen de `email`.
     */
    public function enviarVerificacionDelCorreoPendiente(): void
    {
        if ($this->correo_pendiente === null) {
            return;
        }

        $destinataria = clone $this;
        $destinataria->email = $this->correo_pendiente;
        $destinataria->sendEmailVerificationNotification();
    }

    /**
     * Nombre de la ruta inicial según el rol efectivo.
     */
    public function rutaInicio(): string
    {
        return $this->rolEfectivo()->rutaInicio();
    }

    /**
     * "Activada el 12 ago 2026, 18:40 · con contraseña". Las cuentas de staff anteriores a la 003
     * no tienen fecha de activación (research §12).
     */
    private function textoDeActivacion(): string
    {
        if ($this->activada_en === null) {
            return 'Activa';
        }

        $texto = 'Activada el '.$this->fechaCorta($this->activada_en, conHora: true);

        return $this->metodo_activacion !== null ? $texto.' · '.$this->metodo_activacion->texto() : $texto;
    }

    /**
     * "Enviada el 28 oct 2026 · aún sin activar", con "· venció" si ya pasó el vencimiento.
     */
    private function textoDeInvitacion(): string
    {
        $invitacion = $this->invitacionVigente;

        if ($invitacion === null) {
            return 'Aún sin activar';
        }

        $texto = 'Enviada el '.$this->fechaCorta($invitacion->created_at).' · aún sin activar';

        return $invitacion->estaVencida() ? $texto.' · venció' : $texto;
    }

    /**
     * Fecha en español sin el punto de la abreviatura del mes ("3 sep 2026").
     */
    private function fechaCorta(?CarbonInterface $fecha, bool $conHora = false): string
    {
        if ($fecha === null) {
            return '';
        }

        return str_replace('.', '', $fecha->translatedFormat($conHora ? 'j M Y, H:i' : 'j M Y'));
    }
}
