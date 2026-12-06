<?php

namespace App\Exceptions\Phases;

class CannotRemoveDeliverable extends PhaseException
{
    public function __construct(string $message = 'Solo puedes quitar entregables opcionales que añadiste y que siguen pendientes.')
    {
        parent::__construct($message);
    }
}
