<?php

namespace App\Exceptions\Execution;

/**
 * No se puede presentar un entregable con tareas sin terminar (FR-014).
 */
class DeliveryNotReady extends ExecutionException
{
    /**
     * @param  list<string>  $missing  Nombres de las tareas que no están "Hechas".
     */
    public function __construct(public readonly array $missing)
    {
        parent::__construct('Faltan tareas por terminar para presentar el entregable: '.implode(', ', $missing).'.');
    }
}
