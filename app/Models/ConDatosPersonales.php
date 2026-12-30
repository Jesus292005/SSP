<?php

namespace App\Models;

/**
 * Modelo con datos personales (016, FR-019). RegistrarEnAuditoria guarda estos campos solo con su
 * nombre, nunca con su valor: la auditoría no se puede corregir y los datos personales deben poder
 * borrarse de forma definitiva (constitución, principio I).
 */
interface ConDatosPersonales
{
    /**
     * Columnas con datos personales, estén cifradas o no.
     *
     * @return list<string>
     */
    public function camposPersonales(): array;
}
