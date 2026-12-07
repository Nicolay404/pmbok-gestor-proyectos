<?php

namespace App\Enums;

/**
 * Semáforo de salud del CMI (context/design/design-guidelines.md §4).
 * El color siempre va acompañado de etiqueta textual e icono.
 */
enum HealthStatus: string
{
    case Green = 'green';
    case Amber = 'amber';
    case Red = 'red';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return [
            self::Green->value,
            self::Amber->value,
            self::Red->value,
        ];
    }

    public function label(): string
    {
        return match ($this) {
            self::Green => 'En curso',
            self::Amber => 'En riesgo',
            self::Red => 'Crítico',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Green => 'check-circle',
            self::Amber => 'alert-triangle',
            self::Red => 'x-circle',
        };
    }

    /**
     * Clases de Tailwind con contraste AA verificado en la guía de diseño.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Green => 'bg-salud-verde-fondo text-salud-verde border-salud-verde/30',
            self::Amber => 'bg-salud-ambar-fondo text-salud-ambar border-salud-ambar/30',
            self::Red => 'bg-salud-rojo-fondo text-salud-rojo border-salud-rojo/30',
        };
    }

    /**
     * Orden de prioridad para alertas: menor número = mayor urgencia.
     */
    public function severityOrder(): int
    {
        return match ($this) {
            self::Red => 1,
            self::Amber => 2,
            self::Green => 3,
        };
    }

    public function isAlert(): bool
    {
        return $this !== self::Green;
    }
}
