<?php

namespace App\Enums;

/**
 * Frecuencia de una comunicación del plan (FR-021).
 */
enum CommunicationFrequency: string
{
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Biweekly = 'biweekly';
    case Monthly = 'monthly';
    case PerMilestone = 'per_milestone';
    case OnDemand = 'on_demand';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::Daily => 'Diaria',
            self::Weekly => 'Semanal',
            self::Biweekly => 'Quincenal',
            self::Monthly => 'Mensual',
            self::PerMilestone => 'Por hito',
            self::OnDemand => 'A demanda',
        };
    }
}
