<?php

namespace App\Exceptions\Planning;

/**
 * Fechas o dependencias que incumplen las reglas del cronograma (research R7).
 */
class InvalidSchedule extends PlanningException
{
    public function __construct(string $message = 'El cronograma no es válido.')
    {
        parent::__construct($message);
    }
}
