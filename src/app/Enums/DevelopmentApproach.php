<?php

namespace App\Enums;

/**
 * Enfoque de desarrollo del proyecto (FR-001, PMBOK 7: dominio de Enfoque de desarrollo y ciclo de vida).
 * Decide qué modelo de alcance se admite: EDT, backlog o ambos (FR-002).
 */
enum DevelopmentApproach: string
{
    case Predictive = 'predictive';
    case Agile = 'agile';
    case Hybrid = 'hybrid';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $approach): string => $approach->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::Predictive => 'Predictivo',
            self::Agile => 'Ágil',
            self::Hybrid => 'Híbrido',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Predictive => 'Alcance definido al inicio y descompuesto en una EDT; el cronograma sigue el plan.',
            self::Agile => 'Alcance en un backlog priorizado; las actividades representan iteraciones y entregas.',
            self::Hybrid => 'Combina una EDT para lo estable y un backlog para lo que cambia.',
        };
    }

    public function allowsKind(ScopeItemKind $kind): bool
    {
        return match ($this) {
            self::Predictive => $kind === ScopeItemKind::Wbs,
            self::Agile => $kind === ScopeItemKind::Backlog,
            self::Hybrid => true,
        };
    }
}
