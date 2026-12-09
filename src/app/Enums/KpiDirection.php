<?php

namespace App\Enums;

/**
 * Dirección de evaluación de umbrales de un KPI del CMI completo (spec 010).
 */
enum KpiDirection: string
{
    case HigherIsBetter = 'higher_is_better';
    case LowerIsBetter = 'lower_is_better';

    public function label(): string
    {
        return match ($this) {
            self::HigherIsBetter => 'Mayor o igual es mejor (>=)',
            self::LowerIsBetter => 'Menor o igual es mejor (<=)',
        };
    }

    public function operator(): string
    {
        return match ($this) {
            self::HigherIsBetter => '>=',
            self::LowerIsBetter => '<=',
        };
    }
}
