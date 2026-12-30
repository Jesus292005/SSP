<?php

namespace App\Policies;

use App\Enums\EstadoEvento;
use App\Enums\RolEfectivo;
use App\Models\Evento;
use App\Models\User;

/**
 * Autorización de los eventos (007, FR-001 y FR-005; contracts/rutas.md). La administradora y la
 * suplente vigente pueden lo mismo; el estado decide qué se permite. Las acciones repiten la revisión
 * del estado con la fila bloqueada (research §3).
 */
class EventoPolicy
{
    public function verLista(User $usuario): bool
    {
        return $this->gestionaEventos($usuario);
    }

    public function crear(User $usuario): bool
    {
        return $this->gestionaEventos($usuario);
    }

    public function ver(User $usuario, Evento $evento): bool
    {
        return $this->gestionaEventos($usuario);
    }

    public function editar(User $usuario, Evento $evento): bool
    {
        return $this->gestionaEventos($usuario)
            && in_array($evento->estado, [EstadoEvento::Borrador, EstadoEvento::InscripcionesAbiertas], true);
    }

    public function eliminar(User $usuario, Evento $evento): bool
    {
        return $this->gestionaEventos($usuario) && $evento->estado === EstadoEvento::Borrador;
    }

    public function abrirInscripciones(User $usuario, Evento $evento): bool
    {
        return $this->gestionaEventos($usuario) && $evento->estado === EstadoEvento::Borrador;
    }

    public function cancelar(User $usuario, Evento $evento): bool
    {
        return $this->gestionaEventos($usuario) && $evento->estado === EstadoEvento::InscripcionesAbiertas;
    }

    public function asignarStaff(User $usuario, Evento $evento): bool
    {
        return $this->gestionaEventos($usuario)
            && in_array($evento->estado, [EstadoEvento::Borrador, EstadoEvento::InscripcionesAbiertas, EstadoEvento::EnCurso], true);
    }

    private function gestionaEventos(User $usuario): bool
    {
        return in_array($usuario->rolEfectivo(), [RolEfectivo::Administradora, RolEfectivo::Suplente], true);
    }
}
