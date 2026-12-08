<?php

namespace App\Exceptions\Execution;

/**
 * El responsable no es un miembro activo del equipo del proyecto (FR-005).
 */
class MemberNotAssignable extends ExecutionException
{
    public function __construct(string $message = 'El responsable debe ser un miembro activo del equipo del proyecto.')
    {
        parent::__construct($message);
    }
}
