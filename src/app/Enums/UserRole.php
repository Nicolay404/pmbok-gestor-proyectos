<?php

namespace App\Enums;

enum UserRole: string
{
    case Superadmin = 'superadmin';
    case Manager = 'manager';

    public function label(): string
    {
        return match ($this) {
            self::Superadmin => 'Superadmin',
            self::Manager => 'Administrador',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Superadmin => 'Líder de la PMO: administra usuarios, consulta auditoría y visualiza todo el portafolio en modo lectura.',
            self::Manager => 'Gerente de proyecto: gestiona de forma independiente únicamente sus proyectos asignados.',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $role): string => $role->value, self::cases());
    }
}
