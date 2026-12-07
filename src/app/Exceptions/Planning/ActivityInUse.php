<?php

namespace App\Exceptions\Planning;

/**
 * La actividad tiene partidas asignadas o es predecesora de otra (FR-013).
 */
class ActivityInUse extends PlanningException
{
    public function __construct(string $message = 'No se puede eliminar la actividad mientras tenga partidas o sucesoras.')
    {
        parent::__construct($message);
    }
}
