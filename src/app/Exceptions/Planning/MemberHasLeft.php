<?php

namespace App\Exceptions\Planning;

/**
 * Asignar a un miembro con baja (FR-017).
 */
class MemberHasLeft extends PlanningException
{
    public function __construct(string $message = 'El miembro ya salió del proyecto y no admite asignaciones nuevas.')
    {
        parent::__construct($message);
    }
}
