<?php

namespace App\Enums;

/**
 * Categorías fijas de las partidas del presupuesto (clarificación 4 de la spec 006).
 */
enum BudgetCategory: string
{
    case Personnel = 'personnel';
    case Software = 'software';
    case Equipment = 'equipment';
    case Services = 'services';
    case Other = 'other';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $category): string => $category->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::Personnel => 'Personal',
            self::Software => 'Software y licencias',
            self::Equipment => 'Equipos',
            self::Services => 'Servicios',
            self::Other => 'Otros',
        };
    }
}
