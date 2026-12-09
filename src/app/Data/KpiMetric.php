<?php

namespace App\Data;

use App\Enums\BscPerspective;
use App\Enums\HealthStatus;
use App\Enums\KpiDirection;

/**
 * Ficha completa de un indicador del Balanced Scorecard (spec 010, data-model.md §5).
 */
readonly class KpiMetric
{
    /**
     * @param  array<string, string|int|float|null>  $auxiliary
     * @param  list<array{date: string, value: float}>  $trend
     */
    public function __construct(
        public string $code,
        public BscPerspective $perspective,
        public string $name,
        public string $description,
        public string $formula,
        public string $source,
        public string $unit,
        public KpiDirection $direction,
        public ?float $value,
        public string $formattedValue,
        public array $auxiliary,
        public float $target,
        public float $greenThreshold,
        public float $amberThreshold,
        public ?HealthStatus $status,
        public array $trend,
        public ?string $missingReason = null,
    ) {}

    public function statusLabel(): string
    {
        return $this->status?->label() ?? 'Sin datos';
    }

    public function formattedTarget(): string
    {
        return self::formatNumber($this->target, $this->unit);
    }

    public function formattedThresholds(): string
    {
        $op = $this->direction->operator();
        $green = self::formatNumber($this->greenThreshold, $this->unit);
        $amber = self::formatNumber($this->amberThreshold, $this->unit);

        return "Verde {$op} {$green} · Ámbar {$op} {$amber}";
    }

    public function trendDirection(): ?string
    {
        if (count($this->trend) < 2) {
            return null;
        }

        $previous = $this->trend[count($this->trend) - 2]['value'];
        $current = $this->trend[count($this->trend) - 1]['value'];
        $delta = $current - $previous;

        if (abs($delta) < 0.0001) {
            return 'stable';
        }

        $improved = $this->direction === KpiDirection::HigherIsBetter ? $delta > 0 : $delta < 0;

        return $improved ? 'improving' : 'worsening';
    }

    public static function formatNumber(float $value, string $unit): string
    {
        return match ($unit) {
            'ratio' => number_format($value, 2, '.', ''),
            'percent' => number_format($value, 1, '.', '').' %',
            'score_5' => number_format($value, 2, '.', '').' / 5',
            'hours' => number_format($value, 1, '.', '').' h',
            default => number_format($value, 0, '.', ''),
        };
    }
}
