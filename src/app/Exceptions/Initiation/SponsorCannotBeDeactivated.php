<?php

namespace App\Exceptions\Initiation;

/**
 * El sponsor del acta no se puede desactivar mientras el proyecto está en Inicio (FR-003b).
 */
class SponsorCannotBeDeactivated extends InitiationException
{
    public function __construct(string $message = 'Designa otro sponsor en el acta antes de desactivarlo.')
    {
        parent::__construct($message);
    }
}
