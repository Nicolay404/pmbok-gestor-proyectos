<?php

namespace App\Enums;

/**
 * Estado de seguimiento de un riesgo del proyecto (spec 008, FR-017).
 */
enum RiskStatus: string
{
    case Identified = 'identified';
    case Monitoring = 'monitoring';
    case Mitigated = 'mitigated';
    case Materialized = 'materialized';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Identified => 'Identificado',
            self::Monitoring => 'En seguimiento',
            self::Mitigated => 'Mitigado',
            self::Materialized => 'Materializado',
            self::Closed => 'Cerrado',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Identified => 'border-borde bg-fondo text-texto',
            self::Monitoring => 'border-primario bg-primario-suave text-primario',
            self::Mitigated => 'border-salud-verde bg-salud-verde-fondo text-salud-verde',
            self::Materialized => 'border-salud-rojo bg-salud-rojo-fondo text-salud-rojo',
            self::Closed => 'border-texto-secundario bg-superficie text-texto-secundario',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Identified => 'circle',
            self::Monitoring => 'activity',
            self::Mitigated => 'shield',
            self::Materialized => 'alert-triangle',
            self::Closed => 'check-circle',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Identified, self::Monitoring, self::Materialized], true);
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }
}
