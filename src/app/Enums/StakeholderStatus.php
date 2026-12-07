<?php

namespace App\Enums;

/**
 * Estado del interesado en el registro (FR-003). Un inactivo se conserva para el historial.
 */
enum StakeholderStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Activo',
            self::Inactive => 'Inactivo',
        };
    }
}
