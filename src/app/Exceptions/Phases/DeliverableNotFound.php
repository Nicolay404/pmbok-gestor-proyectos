<?php

namespace App\Exceptions\Phases;

class DeliverableNotFound extends PhaseException
{
    public function __construct(string $message = 'El entregable no existe en este proyecto.')
    {
        parent::__construct($message);
    }
}
