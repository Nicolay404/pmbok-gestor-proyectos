<?php

namespace App\Exceptions\Phases;

class PhaseAlreadyCompleted extends PhaseException
{
    public function __construct(string $message = 'Solo se pueden añadir entregables a la fase actual o a fases futuras.')
    {
        parent::__construct($message);
    }
}
