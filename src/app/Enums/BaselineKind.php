<?php

namespace App\Enums;

/**
 * Las tres líneas base que se congelan al aprobar la planificación (FR-014).
 */
enum BaselineKind: string
{
    case Scope = 'scope';
    case Schedule = 'schedule';
    case Cost = 'cost';

    public function label(): string
    {
        return match ($this) {
            self::Scope => 'Alcance',
            self::Schedule => 'Cronograma',
            self::Cost => 'Costo',
        };
    }
}
