<?php

namespace App\Exceptions\Planning;

/**
 * El elemento de alcance tiene hijos o actividades asociadas (FR-006).
 */
class ScopeItemInUse extends PlanningException
{
    public function __construct(string $message = 'No se puede eliminar el elemento mientras tenga hijos o actividades asociadas.')
    {
        parent::__construct($message);
    }
}
