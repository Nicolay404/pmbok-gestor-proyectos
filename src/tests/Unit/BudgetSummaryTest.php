<?php

use App\Services\Planning\BudgetSummary;

function summaryLines(): array
{
    return [
        planBudgetLine('a1', ['category' => 'personnel', 'amount_cents' => 300_050]),
        planBudgetLine('a1', ['category' => 'software', 'amount_cents' => 100_000]),
        planBudgetLine('a2', ['category' => 'personnel', 'amount_cents' => 200_000]),
    ];
}

it('suma el total en centavos exactos (BudgetLine.amount_cents)', function (): void {
    expect((new BudgetSummary(summaryLines(), 1_000_000))->total())->toBe(600_050);
});

it('agrupa los subtotales por categoría y por actividad', function (): void {
    $summary = new BudgetSummary(summaryLines(), null);

    expect($summary->byCategory())->toBe(['personnel' => 500_050, 'software' => 100_000])
        ->and($summary->byActivity())->toBe(['a1' => 400_050, 'a2' => 200_000]);
});

it('compara con el presupuesto preliminar del acta en valor y en porcentaje', function (): void {
    $summary = new BudgetSummary(summaryLines(), 500_000);

    expect($summary->difference())->toBe(100_050)
        ->and($summary->differencePercent())->toBe(20.01)
        ->and($summary->exceedsPreliminary())->toBeTrue();
});

it('muestra diferencia negativa cuando queda por debajo del preliminar', function (): void {
    $summary = new BudgetSummary(summaryLines(), 1_000_000);

    expect($summary->difference())->toBe(-399_950)
        ->and($summary->exceedsPreliminary())->toBeFalse();
});

it('sin acta no hay diferencia que mostrar', function (): void {
    $summary = new BudgetSummary(summaryLines(), null);

    expect($summary->difference())->toBeNull()
        ->and($summary->differencePercent())->toBeNull()
        ->and($summary->exceedsPreliminary())->toBeFalse();
});

it('sin partidas el total es cero', function (): void {
    $summary = new BudgetSummary([], 500_000);

    expect($summary->total())->toBe(0)
        ->and($summary->byCategory())->toBe([])
        ->and($summary->difference())->toBe(-500_000);
});
