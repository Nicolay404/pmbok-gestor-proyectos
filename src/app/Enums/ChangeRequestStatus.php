<?php

namespace App\Enums;

/**
 * Estado del ciclo de vida de una solicitud de cambio (spec 008, FR-010 a FR-014).
 */
enum ChangeRequestStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Approved => 'Aprobada',
            self::Rejected => 'Rechazada',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'border-salud-ambar bg-salud-ambar-fondo text-salud-ambar',
            self::Approved => 'border-salud-verde bg-salud-verde-fondo text-salud-verde',
            self::Rejected => 'border-salud-rojo bg-salud-rojo-fondo text-salud-rojo',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'clock',
            self::Approved => 'check-circle',
            self::Rejected => 'x-circle',
        };
    }

    public function isFinal(): bool
    {
        return $this !== self::Pending;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }
}
