<?php

namespace App\Enums;

/**
 * Estado del plan del proyecto (ADR-006): abierto, bloqueándose o con las líneas base congeladas.
 */
enum PlanStatus: string
{
    case Open = 'open';
    case Freezing = 'freezing';
    case Frozen = 'frozen';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Abierta',
            self::Freezing => 'Congelándose',
            self::Frozen => 'Congelada',
        };
    }
}
