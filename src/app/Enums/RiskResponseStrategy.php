<?php

namespace App\Enums;

/**
 * Estrategia de respuesta a un riesgo (FR-019, PMBOK 7: dominio de Incertidumbre).
 */
enum RiskResponseStrategy: string
{
    case Avoid = 'avoid';
    case Mitigate = 'mitigate';
    case Transfer = 'transfer';
    case Accept = 'accept';
    case Escalate = 'escalate';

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
            self::Avoid => 'Evitar',
            self::Mitigate => 'Mitigar',
            self::Transfer => 'Transferir',
            self::Accept => 'Aceptar',
            self::Escalate => 'Escalar',
        };
    }
}
