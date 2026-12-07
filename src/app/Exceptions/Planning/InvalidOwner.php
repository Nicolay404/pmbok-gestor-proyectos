<?php

namespace App\Exceptions\Planning;

/**
 * Responsable de un riesgo o una comunicación que no es válido (research R10 y R12).
 */
class InvalidOwner extends PlanningException
{
    public function __construct(string $message = 'El responsable elegido no es un miembro activo del equipo ni un interesado activo de este proyecto.')
    {
        parent::__construct($message);
    }
}
