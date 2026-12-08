<?php

namespace App\Exceptions\Closing;

use App\Exceptions\Planning\PlanningException;

/**
 * Las acciones de cierre solo existen con el proyecto Activo en la fase de Cierre (FR-019).
 */
class NotInClosingPhase extends PlanningException
{
    public function __construct(string $message = 'Esta acción solo está disponible con el proyecto Activo en la fase de Cierre.')
    {
        parent::__construct($message);
    }
}
