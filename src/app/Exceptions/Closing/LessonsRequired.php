<?php

namespace App\Exceptions\Closing;

use App\Exceptions\Planning\PlanningException;

/**
 * La consolidación exige al menos una lección aprendida (FR-010).
 */
class LessonsRequired extends PlanningException
{
    public function __construct(string $message = 'Registra al menos una lección aprendida antes de confirmar la consolidación.')
    {
        parent::__construct($message);
    }
}
