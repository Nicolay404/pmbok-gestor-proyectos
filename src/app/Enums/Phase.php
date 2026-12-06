<?php

namespace App\Enums;

/**
 * Fases del ciclo de vida de un proyecto (PMBOK 7, constitución I). El orden es fijo.
 */
enum Phase: string
{
    case Initiation = 'initiation';
    case Planning = 'planning';
    case Execution = 'execution';
    case MonitoringControl = 'monitoring_control';
    case Closing = 'closing';

    /**
     * @return list<self>
     */
    public static function ordered(): array
    {
        return [
            self::Initiation,
            self::Planning,
            self::Execution,
            self::MonitoringControl,
            self::Closing,
        ];
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $phase): string => $phase->value, self::ordered());
    }

    public function order(): int
    {
        return (int) array_search($this, self::ordered(), true) + 1;
    }

    public function next(): ?self
    {
        return self::ordered()[$this->order()] ?? null;
    }

    public function previous(): ?self
    {
        return $this->order() > 1 ? self::ordered()[$this->order() - 2] : null;
    }

    public function isBefore(self $other): bool
    {
        return $this->order() < $other->order();
    }

    public function label(): string
    {
        return match ($this) {
            self::Initiation => 'Inicio',
            self::Planning => 'Planificación',
            self::Execution => 'Ejecución',
            self::MonitoringControl => 'Seguimiento y control',
            self::Closing => 'Cierre',
        };
    }

    /**
     * Clases de Tailwind con los tokens de fase de la guía de diseño (fondo pastel y acento).
     */
    public function surfaceClasses(): string
    {
        return match ($this) {
            self::Initiation => 'bg-fase-inicio-fondo text-fase-inicio border-fase-inicio',
            self::Planning => 'bg-fase-planificacion-fondo text-fase-planificacion border-fase-planificacion',
            self::Execution => 'bg-fase-ejecucion-fondo text-fase-ejecucion border-fase-ejecucion',
            self::MonitoringControl => 'bg-fase-seguimiento-fondo text-fase-seguimiento border-fase-seguimiento',
            self::Closing => 'bg-fase-cierre-fondo text-fase-cierre border-fase-cierre',
        };
    }
}
