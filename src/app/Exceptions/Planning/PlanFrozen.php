<?php

namespace App\Exceptions\Planning;

/**
 * La planificación no admite cambios directos: está bloqueándose o ya tiene sus líneas base congeladas (FR-015).
 */
class PlanFrozen extends PlanningException
{
    public function __construct(string $message = 'La planificación está congelada: los cambios se tramitan como solicitud de cambio.')
    {
        parent::__construct($message);
    }
}
