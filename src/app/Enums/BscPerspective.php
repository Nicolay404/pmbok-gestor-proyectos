<?php

namespace App\Enums;

/**
 * Las cuatro perspectivas del Cuadro de Mando Integral (Balanced Scorecard, spec 010).
 */
enum BscPerspective: string
{
    case Financial = 'financial';
    case ClientStakeholders = 'client_stakeholders';
    case InternalProcesses = 'internal_processes';
    case LearningGrowth = 'learning_growth';

    public function label(): string
    {
        return match ($this) {
            self::Financial => 'Financiera',
            self::ClientStakeholders => 'Cliente e interesados',
            self::InternalProcesses => 'Procesos internos',
            self::LearningGrowth => 'Aprendizaje y crecimiento',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Financial => 'Eficiencia en costos, desviación presupuestaria y proyección final frente al presupuesto autorizado.',
            self::ClientStakeholders => 'Aceptación formal de entregables, percepción del sponsor e incidentes que impactan la entrega.',
            self::InternalProcesses => 'Desempeño del cronograma, cumplimiento de hitos, control de cambios y exposición a riesgos altos.',
            self::LearningGrowth => 'Capitalización de lecciones aprendidas, fortalecimiento de competencias y estabilidad del equipo.',
        };
    }

    public function pmbokDomains(): string
    {
        return match ($this) {
            self::Financial => 'Medición y Planificación',
            self::ClientStakeholders => 'Interesados y Entrega',
            self::InternalProcesses => 'Trabajo del proyecto, Medición e Incertidumbre',
            self::LearningGrowth => 'Equipo y Trabajo del proyecto',
        };
    }

    public function widgetId(): string
    {
        return match ($this) {
            self::Financial => 'bsc_financial',
            self::ClientStakeholders => 'bsc_client_stakeholders',
            self::InternalProcesses => 'bsc_internal_processes',
            self::LearningGrowth => 'bsc_learning_growth',
        };
    }

    /**
     * @return list<self>
     */
    public static function ordered(): array
    {
        return [
            self::Financial,
            self::ClientStakeholders,
            self::InternalProcesses,
            self::LearningGrowth,
        ];
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
