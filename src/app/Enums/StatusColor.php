<?php

namespace App\Enums;

/**
 * Pares de color de la tabla "Estados de proyecto" de la guía de diseño, con contraste AA verificado.
 */
enum StatusColor: string
{
    case Primary = 'primary';
    case PrimaryStrong = 'primary-strong';
    case Neutral = 'neutral';
    case Dark = 'dark';
    case Outline = 'outline';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $color): string => $color->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::Primary => 'Morado suave',
            self::PrimaryStrong => 'Morado intenso',
            self::Neutral => 'Gris con borde',
            self::Dark => 'Oscuro',
            self::Outline => 'Contorno',
        };
    }

    public function classes(): string
    {
        return match ($this) {
            self::Primary => 'bg-primario-suave text-primario border-primario-suave',
            self::PrimaryStrong => 'bg-primario-hover text-white border-primario-hover',
            self::Neutral => 'bg-superficie text-texto-secundario border-texto-secundario',
            self::Dark => 'bg-estado-oscuro text-white border-estado-oscuro',
            self::Outline => 'bg-fondo text-texto border-texto',
        };
    }
}
