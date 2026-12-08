<?php

namespace App\Exceptions\Execution;

/**
 * La tarea tiene registros de trabajo o incidentes (FR-007).
 */
class TaskInUse extends ExecutionException
{
    public function __construct(string $message = 'La tarea tiene registros de horas y costos o incidentes: corrígelos o elimínalos antes de borrarla.')
    {
        parent::__construct($message);
    }
}
