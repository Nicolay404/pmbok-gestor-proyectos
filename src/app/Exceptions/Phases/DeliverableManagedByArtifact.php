<?php

namespace App\Exceptions\Phases;

/**
 * El entregable se completa y reabre solo desde su artefacto (FR-016, research R4).
 */
class DeliverableManagedByArtifact extends PhaseException
{
    public function __construct(public readonly string $artifact = 'su artefacto')
    {
        parent::__construct('Este entregable se completa desde '.$artifact.'.');
    }
}
