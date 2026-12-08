<?php

namespace App\Exceptions\Monitoring;

use RuntimeException;

class InvalidChangeProposal extends RuntimeException
{
    public function __construct(string $message = 'La propuesta de cambio sobre la línea base no es válida.')
    {
        parent::__construct($message);
    }
}
