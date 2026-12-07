<?php

namespace App\Enums;

/**
 * Los 8 dominios de desempeño del PMBOK 7.ª edición (constitución I).
 */
enum PerformanceDomain: string
{
    case Stakeholders = 'stakeholders';
    case Team = 'team';
    case DevelopmentApproach = 'development_approach';
    case Planning = 'planning';
    case ProjectWork = 'project_work';
    case Delivery = 'delivery';
    case Measurement = 'measurement';
    case Uncertainty = 'uncertainty';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $domain): string => $domain->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::Stakeholders => 'Interesados',
            self::Team => 'Equipo',
            self::DevelopmentApproach => 'Enfoque de desarrollo y ciclo de vida',
            self::Planning => 'Planificación',
            self::ProjectWork => 'Trabajo del proyecto',
            self::Delivery => 'Entrega',
            self::Measurement => 'Medición',
            self::Uncertainty => 'Incertidumbre',
        };
    }
}
