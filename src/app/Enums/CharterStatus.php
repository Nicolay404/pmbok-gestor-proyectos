<?php

namespace App\Enums;

/**
 * Estado del acta de constitución (FR-008, FR-014).
 */
enum CharterStatus: string
{
    case Draft = 'draft';
    case Approved = 'approved';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::Approved => 'Aprobada',
        };
    }
}
