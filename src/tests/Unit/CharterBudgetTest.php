<?php

use App\Data\CharterData;

it('convierte el importe preliminar a centavos de dólar (research R7)', function (string $amount, int $cents): void {
    expect(CharterData::budgetToCents($amount))->toBe($cents);
})->with([
    'entero' => ['12500', 1_250_000],
    'un decimal con coma' => ['12500,5', 1_250_050],
    'dos decimales con punto' => ['12500.75', 1_250_075],
    'céntimo mínimo' => ['0,01', 1],
    'máximo' => ['999999999,99', 99_999_999_999],
]);

it('rechaza importes no válidos (research R7)', function (string $amount): void {
    CharterData::budgetToCents($amount);
})->with([
    'cero' => ['0'],
    'cero con decimales' => ['0,00'],
    'negativo' => ['-100'],
    'tres decimales' => ['12500,555'],
    'texto' => ['doce mil'],
    'sobre el máximo' => ['1000000000'],
])->throws(InvalidArgumentException::class);

it('muestra el importe con formato de dólares', function (): void {
    expect(CharterData::formatBudget(1_250_000))->toBe('US$ 12.500,00')
        ->and(CharterData::formatBudget(1_250_050))->toBe('US$ 12.500,50')
        ->and(CharterData::formatBudget(99))->toBe('US$ 0,99')
        ->and(CharterData::budgetInput(1_250_050))->toBe('12500,50')
        ->and(CharterData::budgetInput(null))->toBe('');
});

it('separa los supuestos y restricciones uno por línea, sin líneas vacías (research R9)', function (): void {
    expect(CharterData::lines("  Primero \r\n\nSegundo\n   \nTercero  "))->toBe(['Primero', 'Segundo', 'Tercero'])
        ->and(CharterData::lines(null))->toBe([])
        ->and(CharterData::lines(''))->toBe([]);
});
