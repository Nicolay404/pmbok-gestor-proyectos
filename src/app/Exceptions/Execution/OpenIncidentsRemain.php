<?php

namespace App\Exceptions\Execution;

/**
 * "Sin incidentes por ahora" no vale mientras haya incidentes sin resolver (FR-012).
 */
class OpenIncidentsRemain extends ExecutionException
{
    public function __construct(public readonly int $count)
    {
        parent::__construct($count === 1
            ? 'Hay 1 incidente sin resolver: resuélvelo antes de declarar que no hay incidentes.'
            : "Hay {$count} incidentes sin resolver: resuélvelos antes de declarar que no hay incidentes.");
    }
}
