<?php

namespace App\Exceptions\Initiation;

/**
 * El interesado ya se usó como sponsor o aprobador y no se puede eliminar (FR-003a).
 */
class StakeholderInUse extends InitiationException
{
    public function __construct(string $message = 'Este interesado ya participó en el proyecto; desactívalo en lugar de eliminarlo.')
    {
        parent::__construct($message);
    }
}
