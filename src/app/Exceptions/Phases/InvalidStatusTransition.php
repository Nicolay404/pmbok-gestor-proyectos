<?php

namespace App\Exceptions\Phases;

class InvalidStatusTransition extends PhaseException
{
    public function __construct(string $message = 'Ese cambio de estado no está permitido.')
    {
        parent::__construct($message);
    }
}
