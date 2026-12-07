<?php

namespace App\Enums;

/**
 * Letra de la matriz RACI de una celda (FR-018).
 */
enum RaciRole: string
{
    case Responsible = 'R';
    case Accountable = 'A';
    case Consulted = 'C';
    case Informed = 'I';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::Responsible => 'Responsable',
            self::Accountable => 'Aprueba y rinde cuentas',
            self::Consulted => 'Consultado',
            self::Informed => 'Informado',
        };
    }
}
