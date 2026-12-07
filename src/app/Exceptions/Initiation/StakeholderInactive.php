<?php

namespace App\Exceptions\Initiation;

/**
 * Un interesado inactivo o de otro proyecto no puede ser sponsor ni aprobar un paso (FR-003, FR-017).
 */
class StakeholderInactive extends InitiationException
{
    public function __construct(string $message = 'El interesado elegido no está activo en este proyecto. Elige otro.')
    {
        parent::__construct($message);
    }
}
