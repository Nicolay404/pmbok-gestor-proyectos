<?php

namespace App\Exceptions\Closing;

use App\Exceptions\Planning\PlanningException;

/**
 * El cierre no puede aprobarse mientras alguna condición de cierre no se cumpla (FR-013).
 */
class ClosingConditionsUnmet extends PlanningException
{
    public function __construct(string $message = 'No se puede cerrar el proyecto: hay condiciones de cierre sin cumplir.')
    {
        parent::__construct($message);
    }
}
