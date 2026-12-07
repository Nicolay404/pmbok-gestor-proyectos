<?php

use App\Enums\RiskLevel;
use App\Models\Risk;

/**
 * Los 25 pares de probabilidad e impacto con su severidad y nivel esperados (FR-019).
 *
 * @return array<string, array{int, int, int, string}>
 */
function riskPairs(): array
{
    $pairs = [];

    for ($probability = 1; $probability <= 5; $probability++) {
        for ($impact = 1; $impact <= 5; $impact++) {
            $severity = $probability * $impact;
            $level = match (true) {
                $severity <= 4 => 'low',
                $severity <= 12 => 'medium',
                default => 'high',
            };
            $pairs["probabilidad {$probability} e impacto {$impact}"] = [$probability, $impact, $severity, $level];
        }
    }

    return $pairs;
}

it('calcula la severidad como probabilidad por impacto y su nivel (Risk.severity)', function (int $probability, int $impact, int $severity, string $level): void {
    expect(Risk::severityFor($probability, $impact))->toBe($severity)
        ->and(RiskLevel::fromSeverity($severity)->value)->toBe($level);
})->with(riskPairs());

it('el nivel alto empieza en 15: no existen severidades de 13 y 14 con escala de 1 a 5', function (): void {
    $severities = collect(riskPairs())->pluck(2)->unique()->sort()->values()->all();

    expect($severities)->toBe([1, 2, 3, 4, 5, 6, 8, 9, 10, 12, 15, 16, 20, 25])
        ->and($severities)->not->toContain(13, 14);
});

it('muestra cada nivel con texto e icono, no solo con color', function (): void {
    expect(RiskLevel::Low->label())->toBe('Bajo')
        ->and(RiskLevel::Medium->label())->toBe('Medio')
        ->and(RiskLevel::High->label())->toBe('Alto')
        ->and(RiskLevel::Low->icon())->toBe('check-circle')
        ->and(RiskLevel::Medium->icon())->toBe('alert-triangle')
        ->and(RiskLevel::High->icon())->toBe('x-circle')
        ->and(RiskLevel::High->classes())->not->toBe(RiskLevel::Low->classes());
});
