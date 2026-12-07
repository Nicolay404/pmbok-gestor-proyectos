<?php

namespace App\Exceptions\Planning;

/**
 * Otra aprobación está congelando las líneas base en este momento (ADR-006).
 */
class PlanFreezing extends PlanningException
{
    public function __construct(string $message = 'La planificación se está congelando; vuelve a intentarlo en unos segundos.')
    {
        parent::__construct($message);
    }
}
