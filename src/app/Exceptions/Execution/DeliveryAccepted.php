<?php

namespace App\Exceptions\Execution;

/**
 * Las tareas de un entregable aceptado por el cliente no se mueven ni se eliminan (FR-016).
 */
class DeliveryAccepted extends ExecutionException
{
    public function __construct(string $message = 'Ese entregable ya fue aceptado por el cliente: no se pueden mover sus tareas.')
    {
        parent::__construct($message);
    }
}
