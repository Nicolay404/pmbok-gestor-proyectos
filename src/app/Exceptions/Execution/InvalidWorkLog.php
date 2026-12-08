<?php

namespace App\Exceptions\Execution;

/**
 * Registro de trabajo inválido (FR-008).
 */
class InvalidWorkLog extends ExecutionException
{
    public function __construct(string $message = 'El registro de trabajo no es válido.')
    {
        parent::__construct($message);
    }
}
