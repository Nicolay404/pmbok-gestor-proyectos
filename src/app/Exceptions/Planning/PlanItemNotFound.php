<?php

namespace App\Exceptions\Planning;

/**
 * El elemento de alcance, actividad o partida no existe en el plan. Los controladores lo traducen en un 404.
 */
class PlanItemNotFound extends PlanningException
{
    public function __construct(string $message = 'El elemento no existe en la planificación.')
    {
        parent::__construct($message);
    }
}
