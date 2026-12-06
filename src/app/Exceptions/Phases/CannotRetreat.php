<?php

namespace App\Exceptions\Phases;

class CannotRetreat extends PhaseException
{
    public function __construct(string $message = 'No se puede retroceder: el proyecto está en la fase Inicio.')
    {
        parent::__construct($message);
    }
}
