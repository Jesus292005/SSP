<?php

namespace Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo de prueba con un campo cifrado, para comprobar que la auditoría guarda solo el
 * nombre de los campos cifrados (FR-034). Su tabla la crea la prueba como temporal.
 *
 * @property int $id
 * @property string $nombre
 * @property string|null $padecimiento
 */
class ModeloConCifrado extends Model
{
    public const TABLA = 'modelos_con_cifrado';

    protected $table = self::TABLA;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = ['nombre', 'padecimiento'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'padecimiento' => 'encrypted',
        ];
    }
}
