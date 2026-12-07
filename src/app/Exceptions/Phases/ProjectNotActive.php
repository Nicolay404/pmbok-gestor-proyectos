<?php

namespace App\Exceptions\Phases;

class ProjectNotActive extends PhaseException
{
    public function __construct(string $message = 'El proyecto no está activo: está en pausa, cerrado o cancelado y no admite cambios.')
    {
        parent::__construct($message);
    }
}
