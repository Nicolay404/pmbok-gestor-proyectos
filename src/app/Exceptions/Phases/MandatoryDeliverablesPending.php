<?php

namespace App\Exceptions\Phases;

/**
 * No se puede aprobar el avance: faltan entregables obligatorios de la fase actual (FR-012).
 */
class MandatoryDeliverablesPending extends PhaseException
{
    /**
     * @param  list<string>  $missing  Nombres de los entregables pendientes.
     */
    public function __construct(public readonly array $missing)
    {
        parent::__construct('Faltan entregables obligatorios para avanzar: '.implode(', ', $missing).'.');
    }
}
