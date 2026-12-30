<?php

namespace App\Google;

use App\Enums\OrigenConGoogle;
use Illuminate\Contracts\Session\Session;

/**
 * Datos temporales de "Continuar con Google", en la sesión (004, research §3; FR-018): desde dónde
 * empezó la persona y, si falta crear su cuenta, los datos de Google que esperan en "Completa tus
 * datos". Se pierden al vencer la sesión.
 */
class ProcesoConGoogle
{
    private const PROCESO = 'google.proceso';

    private const REGISTRO = 'google.registro';

    public function __construct(private readonly Session $sesion) {}

    /**
     * Empieza un proceso y descarta el anterior.
     *
     * @param  int|null  $invitacion  Id de la invitación de staff, al activar.
     * @param  string|null  $direccion  Dirección firmada de "Activa tu cuenta", para poder regresar.
     */
    public function iniciar(OrigenConGoogle $origen, ?int $invitacion = null, ?string $direccion = null): void
    {
        $this->olvidarRegistro();
        $this->sesion->put(self::PROCESO, [
            'origen' => $origen->value,
            'invitacion' => $invitacion,
            'direccion' => $direccion,
        ]);
    }

    /**
     * Saca el proceso de la sesión: cada regreso de Google se atiende una sola vez.
     *
     * @return array{origen: OrigenConGoogle, invitacion: int|null, direccion: string|null}|null
     */
    public function tomar(): ?array
    {
        $proceso = $this->sesion->pull(self::PROCESO);

        if (! is_array($proceso)) {
            return null;
        }

        return [
            'origen' => OrigenConGoogle::from($proceso['origen']),
            'invitacion' => $proceso['invitacion'],
            'direccion' => $proceso['direccion'],
        ];
    }

    public function guardarRegistro(CuentaDeGoogle $cuenta): void
    {
        // Solo se guardan textos: Laravel no guarda objetos en la sesión por defecto.
        $this->sesion->put(self::REGISTRO, [
            'id' => $cuenta->id,
            'correo' => $cuenta->correo,
            'nombre' => $cuenta->nombre,
            'apellidos' => $cuenta->apellidos,
        ]);
    }

    public function registro(): ?CuentaDeGoogle
    {
        $registro = $this->sesion->get(self::REGISTRO);

        if (! is_array($registro)) {
            return null;
        }

        // Solo se guarda un registro cuando Google ya confirmó el correo.
        return new CuentaDeGoogle($registro['id'], $registro['correo'], true, $registro['nombre'], $registro['apellidos']);
    }

    public function olvidarRegistro(): void
    {
        $this->sesion->forget(self::REGISTRO);
    }
}
