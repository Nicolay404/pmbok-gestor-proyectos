<?php

namespace App\Exceptions\Planning;

/**
 * Mover bajo un descendiente, bajo un padre inexistente o superar la profundidad máxima de la EDT (research R6).
 */
class InvalidScopeMove extends PlanningException
{
    public function __construct(string $message = 'Ese movimiento no es válido en la EDT.')
    {
        parent::__construct($message);
    }
}
