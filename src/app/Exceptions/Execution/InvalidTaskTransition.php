<?php

namespace App\Exceptions\Execution;

/**
 * Estado y avance incoherentes en una tarea (FR-003).
 */
class InvalidTaskTransition extends ExecutionException
{
    public function __construct(string $message = 'El avance no es coherente con el estado: Por hacer es 0 %, Hecha es 100 % y las demás columnas van de 0 % a 99 %.')
    {
        parent::__construct($message);
    }
}
