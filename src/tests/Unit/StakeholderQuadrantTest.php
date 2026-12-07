<?php

use App\Enums\StakeholderQuadrant;

it('ubica al interesado en su cuadrante con 4 y 5 como nivel alto (FR-002)', function (int $power, int $interest, StakeholderQuadrant $expected): void {
    expect(StakeholderQuadrant::fromLevels($power, $interest))->toBe($expected);
})->with([
    'esquina alta y alta' => [5, 5, StakeholderQuadrant::ManageClosely],
    'borde 4 y 4' => [4, 4, StakeholderQuadrant::ManageClosely],
    'poder alto, interés en el borde bajo' => [4, 3, StakeholderQuadrant::KeepSatisfied],
    'poder máximo, interés mínimo' => [5, 1, StakeholderQuadrant::KeepSatisfied],
    'poder en el borde bajo, interés alto' => [3, 4, StakeholderQuadrant::KeepInformed],
    'poder mínimo, interés máximo' => [1, 5, StakeholderQuadrant::KeepInformed],
    'borde 3 y 3' => [3, 3, StakeholderQuadrant::Monitor],
    'esquina baja y baja' => [1, 1, StakeholderQuadrant::Monitor],
]);

it('da a cada cuadrante una etiqueta y una sugerencia en español', function (): void {
    expect(StakeholderQuadrant::ManageClosely->label())->toBe('Gestionar de cerca')
        ->and(StakeholderQuadrant::KeepSatisfied->label())->toBe('Mantener satisfecho')
        ->and(StakeholderQuadrant::KeepInformed->label())->toBe('Mantener informado')
        ->and(StakeholderQuadrant::Monitor->label())->toBe('Monitorear')
        ->and(StakeholderQuadrant::ManageClosely->suggestion())->toBe('Involucrar en las decisiones clave.')
        ->and(StakeholderQuadrant::KeepSatisfied->suggestion())->toBe('Consultar y atender sus necesidades.')
        ->and(StakeholderQuadrant::KeepInformed->suggestion())->toBe('Informar con regularidad.')
        ->and(StakeholderQuadrant::Monitor->suggestion())->toBe('Seguimiento con esfuerzo mínimo.');
});

it('presenta los cuadrantes en el orden de la matriz: arriba los de poder alto', function (): void {
    expect(StakeholderQuadrant::matrixOrder())->toBe([
        StakeholderQuadrant::KeepSatisfied,
        StakeholderQuadrant::ManageClosely,
        StakeholderQuadrant::Monitor,
        StakeholderQuadrant::KeepInformed,
    ]);
});
