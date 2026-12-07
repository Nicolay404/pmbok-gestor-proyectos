<?php

namespace App\Enums;

/**
 * Tipo de registro del historial de fases (FR-015).
 */
enum TransitionType: string
{
    case Advance = 'advance';
    case Rejection = 'rejection';
    case Retreat = 'retreat';

    public function label(): string
    {
        return match ($this) {
            self::Advance => 'Aprobación favorable',
            self::Rejection => 'Aprobación rechazada',
            self::Retreat => 'Retroceso de fase',
        };
    }
}
