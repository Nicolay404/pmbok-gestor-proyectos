<?php

namespace App\Exceptions\Execution;

/**
 * Para resolver un incidente hay que escribir la resolución (FR-011).
 */
class ResolutionRequired extends ExecutionException
{
    public function __construct(string $message = 'Escribe cómo se resolvió el incidente para marcarlo como resuelto.')
    {
        parent::__construct($message);
    }
}
