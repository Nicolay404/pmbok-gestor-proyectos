<?php

namespace App\Exceptions\Execution;

/**
 * El elemento no es un entregable del proyecto: no es un paquete de trabajo ni un elemento de backlog con tareas.
 */
class NotADelivery extends ExecutionException
{
    public function __construct(string $message = 'Ese elemento no es un entregable del proyecto.')
    {
        parent::__construct($message);
    }
}
