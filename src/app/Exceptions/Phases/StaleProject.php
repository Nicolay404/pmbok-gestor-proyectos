<?php

namespace App\Exceptions\Phases;

class StaleProject extends PhaseException
{
    public function __construct(string $message = 'El proyecto cambió mientras lo veías. Revisa su fase actual y vuelve a intentarlo.')
    {
        parent::__construct($message);
    }
}
