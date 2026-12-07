<?php

namespace App\Exceptions\Planning;

/**
 * El tipo de elemento no está admitido por el enfoque (FR-002).
 */
class ScopeKindNotAllowed extends PlanningException
{
    public function __construct(string $message = 'El enfoque elegido no admite ese tipo de elemento de alcance.')
    {
        parent::__construct($message);
    }
}
