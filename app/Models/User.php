<?php

namespace App\Models;

use App\Enums\Rol;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Cuenta de una persona del sistema: administradora, staff o padre.
 *
 * La 001 solo agrega nombre, apellidos y rol; las demás columnas las agregan
 * las funcionalidades 002 a 005 (ver docs/funcionalidades.md).
 *
 * @property int $id
 * @property string $nombre
 * @property string $apellido_paterno
 * @property string|null $apellido_materno
 * @property Rol $rol
 * @property string $email
 */
class User extends Authenticatable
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
        'email',
        'password',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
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
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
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
     * Rol con el que la persona actúa ahora. En la 001 es su rol; la 003 lo cambia
     * para devolver "suplente" durante una suplencia vigente. Nadie más guarda este valor.
     */
    public function rolEfectivo(): string
    {
        return $this->rol->value;
    }
}
