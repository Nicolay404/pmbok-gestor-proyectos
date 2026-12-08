<?php

namespace App\Exceptions\Execution;

/**
 * Decisión del cliente no válida: sin presentar, sin motivo al rechazar o ya decidida (FR-015, FR-016).
 */
class InvalidDecision extends ExecutionException
{
    public function __construct(string $message = 'La decisión del cliente no es válida.')
    {
        parent::__construct($message);
    }
}
