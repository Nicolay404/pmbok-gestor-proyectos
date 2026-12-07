<?php

namespace App\Exceptions\Planning;

/**
 * La versión del plan no coincide: otra escritura se adelantó (research R2 y R15).
 */
class StalePlan extends PlanningException
{
    public function __construct(string $message = 'La planificación cambió mientras la editabas. Revisa la versión actual y vuelve a intentarlo.')
    {
        parent::__construct($message);
    }
}
