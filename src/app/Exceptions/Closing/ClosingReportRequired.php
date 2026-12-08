<?php

namespace App\Exceptions\Closing;

use App\Exceptions\Planning\PlanningException;

/**
 * No se puede cerrar sin un informe final guardado (FR-013).
 */
class ClosingReportRequired extends PlanningException
{
    public function __construct(string $message = 'Guarda el informe final antes de aprobar el cierre.')
    {
        parent::__construct($message);
    }
}
