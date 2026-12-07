<?php

namespace App\Exceptions\Planning;

/**
 * El miembro del equipo tiene asignaciones o responsabilidades (FR-017).
 */
class MemberInUse extends PlanningException
{
    public function __construct(string $message = 'No se puede eliminar al miembro porque figura en la matriz RACI, en un riesgo o en una comunicación. Dalo de baja en su lugar.')
    {
        parent::__construct($message);
    }
}
