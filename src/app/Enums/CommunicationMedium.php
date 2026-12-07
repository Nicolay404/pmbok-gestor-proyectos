<?php

namespace App\Enums;

/**
 * Medio de una comunicación del plan (FR-021).
 */
enum CommunicationMedium: string
{
    case Email = 'email';
    case Meeting = 'meeting';
    case Report = 'report';
    case Chat = 'chat';
    case Other = 'other';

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
            self::Email => 'Correo',
            self::Meeting => 'Reunión',
            self::Report => 'Informe',
            self::Chat => 'Chat',
            self::Other => 'Otro',
        };
    }
}
