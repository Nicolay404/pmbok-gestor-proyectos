<?php

namespace App\Enums;

/**
 * Tipo de responsable de un riesgo o una comunicación: miembro del equipo o interesado (research R10 y R12).
 */
enum OwnerType: string
{
    case TeamMember = 'team_member';
    case Stakeholder = 'stakeholder';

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
            self::TeamMember => 'Miembro del equipo',
            self::Stakeholder => 'Interesado',
        };
    }
}
