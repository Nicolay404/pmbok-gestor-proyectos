<?php

namespace App\Enums;

/**
 * Tipo de registro del historial del acta (FR-013): decisiones del sponsor y reaperturas del gerente.
 */
enum CharterEventType: string
{
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Reopened = 'reopened';

    public function label(): string
    {
        return match ($this) {
            self::Approved => 'Aprobada por el sponsor',
            self::Rejected => 'Rechazada por el sponsor',
            self::Reopened => 'Reabierta',
        };
    }

    public function isDecision(): bool
    {
        return $this !== self::Reopened;
    }
}
