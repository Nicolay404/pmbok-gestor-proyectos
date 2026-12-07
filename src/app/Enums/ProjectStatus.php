<?php

namespace App\Enums;

/**
 * Estado administrativo del proyecto (FR-019). El comportamiento es fijo; el nombre visible,
 * la descripción y el color se editan en el catálogo `project_statuses` (FR-019a).
 */
enum ProjectStatus: string
{
    case Active = 'active';
    case Paused = 'paused';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }

    /**
     * Solo un proyecto Activo admite cambios de entregables y de fase.
     */
    public function allowsWork(): bool
    {
        return $this === self::Active;
    }

    /**
     * Cerrado y Cancelado son finales: no admiten ninguna escritura.
     */
    public function isFinal(): bool
    {
        return $this === self::Closed || $this === self::Cancelled;
    }

    /**
     * Transiciones manuales del Superadmin. Cerrado solo se alcanza por la aprobación de Cierre.
     */
    public function canChangeTo(self $target): bool
    {
        return match ($this) {
            self::Active => in_array($target, [self::Paused, self::Cancelled], true),
            self::Paused => in_array($target, [self::Active, self::Cancelled], true),
            self::Closed, self::Cancelled => false,
        };
    }

    public function defaultLabel(): string
    {
        return match ($this) {
            self::Active => 'Activo',
            self::Paused => 'En pausa',
            self::Closed => 'Cerrado',
            self::Cancelled => 'Cancelado',
        };
    }

    public function defaultDescription(): string
    {
        return match ($this) {
            self::Active => 'El proyecto está en curso y admite cambios de entregables y de fase.',
            self::Paused => 'El proyecto está detenido temporalmente; no admite cambios hasta reactivarse.',
            self::Closed => 'El proyecto terminó con la aprobación de Cierre y queda en solo lectura.',
            self::Cancelled => 'El proyecto se canceló y queda en solo lectura.',
        };
    }

    public function defaultColor(): StatusColor
    {
        return match ($this) {
            self::Active => StatusColor::Primary,
            self::Paused => StatusColor::Neutral,
            self::Closed => StatusColor::Dark,
            self::Cancelled => StatusColor::Outline,
        };
    }

    /**
     * Nombre del icono SVG de `x-icon` que acompaña al nombre del estado (nunca solo color, FR-019a).
     */
    public function icon(): string
    {
        return match ($this) {
            self::Active => 'play',
            self::Paused => 'pause',
            self::Closed => 'check-circle',
            self::Cancelled => 'x-circle',
        };
    }
}
