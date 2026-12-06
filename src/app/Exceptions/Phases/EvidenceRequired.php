<?php

namespace App\Exceptions\Phases;

class EvidenceRequired extends PhaseException
{
    public function __construct(string $message = 'Este entregable es obligatorio: adjunta un archivo o indica un enlace como evidencia.')
    {
        parent::__construct($message);
    }
}
