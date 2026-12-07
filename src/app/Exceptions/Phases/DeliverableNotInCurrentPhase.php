<?php

namespace App\Exceptions\Phases;

class DeliverableNotInCurrentPhase extends PhaseException
{
    public function __construct(string $message = 'Solo se pueden completar o reabrir entregables de la fase actual.')
    {
        parent::__construct($message);
    }
}
