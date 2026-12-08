<?php

namespace App\Exceptions\Execution;

/**
 * La actividad o el elemento de backlog de una tarea no existe en el plan o no es válido (research R2).
 */
class InvalidTaskLink extends ExecutionException
{
    public function __construct(string $message = 'El vínculo de la tarea con la planificación no es válido: elige una actividad (que no sea un hito) o un elemento de backlog del plan.')
    {
        parent::__construct($message);
    }
}
