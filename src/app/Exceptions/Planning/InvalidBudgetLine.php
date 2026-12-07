<?php

namespace App\Exceptions\Planning;

/**
 * La partida referencia una actividad que no existe en el cronograma del proyecto (FR-011).
 */
class InvalidBudgetLine extends PlanningException
{
    public function __construct(string $message = 'La partida no es válida.')
    {
        parent::__construct($message);
    }
}
