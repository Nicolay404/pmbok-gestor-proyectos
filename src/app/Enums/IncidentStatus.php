<?php

namespace App\Enums;

/**
 * Estado de un incidente (data-model.md, `Incident.status`).
 */
enum IncidentStatus: string
{
    case Open = 'open';
    case Resolving = 'resolving';
    case Resolved = 'resolved';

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
            self::Open => 'Abierto',
            self::Resolving => 'En resolución',
            self::Resolved => 'Resuelto',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Open => 'alert-triangle',
            self::Resolving => 'play',
            self::Resolved => 'check-circle',
        };
    }

    /**
     * Un incidente sin resolver es el que sigue abierto o en resolución.
     */
    public function isUnresolved(): bool
    {
        return $this !== self::Resolved;
    }
}
