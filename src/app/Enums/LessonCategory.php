<?php

namespace App\Enums;

/**
 * Categoría de una lección aprendida del proyecto (spec 008, FR-019).
 */
enum LessonCategory: string
{
    case Positive = 'positive';
    case Improvement = 'improvement';

    public function label(): string
    {
        return match ($this) {
            self::Positive => 'Lo que funcionó bien',
            self::Improvement => 'Oportunidad de mejora',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Positive => 'border-salud-verde bg-salud-verde-fondo text-salud-verde',
            self::Improvement => 'border-primario bg-primario-suave text-primario',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $category): string => $category->value, self::cases());
    }
}
