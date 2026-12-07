<?php

namespace App\Enums;

/**
 * Nivel de un riesgo según su severidad (probabilidad por impacto): bajo de 1 a 4, medio de 5 a 12 y alto de 15 a 25
 * (research R10). Se muestra siempre con texto e icono; los colores no usan el semáforo de salud (principio X).
 */
enum RiskLevel: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';

    public static function fromSeverity(int $severity): self
    {
        return match (true) {
            $severity <= 4 => self::Low,
            $severity <= 12 => self::Medium,
            default => self::High,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Bajo',
            self::Medium => 'Medio',
            self::High => 'Alto',
        };
    }

    /**
     * Nombre del icono SVG de `x-icon` que acompaña al nivel.
     */
    public function icon(): string
    {
        return match ($this) {
            self::Low => 'check-circle',
            self::Medium => 'alert-triangle',
            self::High => 'x-circle',
        };
    }

    /**
     * Clases de Tailwind de la insignia del nivel, con tokens de la guía de diseño.
     */
    public function classes(): string
    {
        return match ($this) {
            self::Low => 'border-borde bg-superficie text-texto',
            self::Medium => 'border-primario bg-primario-suave text-primario',
            self::High => 'border-primario bg-primario text-white',
        };
    }
}
