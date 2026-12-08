<?php

namespace App\Enums;

/**
 * Prioridad de un incidente (data-model.md, `Incident.priority`). Se muestra siempre con texto e icono, no solo con color.
 */
enum IncidentPriority: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case Critical = 'critical';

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
            self::Low => 'Baja',
            self::Medium => 'Media',
            self::High => 'Alta',
            self::Critical => 'Crítica',
        };
    }

    /**
     * Posición de menor a mayor gravedad, empezando en 1; sirve para ordenar de más a menos grave.
     */
    public function rank(): int
    {
        return match ($this) {
            self::Low => 1,
            self::Medium => 2,
            self::High => 3,
            self::Critical => 4,
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Low => 'circle',
            self::Medium => 'clock',
            self::High, self::Critical => 'alert-triangle',
        };
    }
}
