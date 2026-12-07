<?php

namespace App\Exceptions\Planning;

/**
 * Se alcanzó el tope de elementos de una lista del plan (research R1, `config/planning.php`).
 */
class PlanLimitReached extends PlanningException
{
    public function __construct(string $list, int $limit)
    {
        parent::__construct("Se alcanzó el máximo de {$limit} {$list} por proyecto.");
    }
}
