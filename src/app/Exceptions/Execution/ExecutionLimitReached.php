<?php

namespace App\Exceptions\Execution;

/**
 * Se alcanzó el tope de registros de un proyecto (config/execution.php).
 */
class ExecutionLimitReached extends ExecutionException
{
    public function __construct(string $message = 'Se alcanzó el máximo de registros que admite el proyecto.')
    {
        parent::__construct($message);
    }
}
