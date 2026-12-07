<?php

use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Enums\StatusColor;

it('ordena las 5 fases del ciclo de vida de PMBOK 7', function (): void {
    expect(Phase::ordered())->toBe([
        Phase::Initiation,
        Phase::Planning,
        Phase::Execution,
        Phase::MonitoringControl,
        Phase::Closing,
    ]);

    expect(Phase::Initiation->order())->toBe(1)
        ->and(Phase::Closing->order())->toBe(5);
});

it('calcula la fase siguiente y la anterior sin saltar fases', function (): void {
    expect(Phase::Initiation->next())->toBe(Phase::Planning)
        ->and(Phase::Planning->next())->toBe(Phase::Execution)
        ->and(Phase::Execution->next())->toBe(Phase::MonitoringControl)
        ->and(Phase::MonitoringControl->next())->toBe(Phase::Closing)
        ->and(Phase::Closing->next())->toBeNull();

    expect(Phase::Closing->previous())->toBe(Phase::MonitoringControl)
        ->and(Phase::Planning->previous())->toBe(Phase::Initiation)
        ->and(Phase::Initiation->previous())->toBeNull();
});

it('nombra las fases en español', function (): void {
    expect(array_map(fn (Phase $phase): string => $phase->label(), Phase::ordered()))
        ->toBe(['Inicio', 'Planificación', 'Ejecución', 'Seguimiento y control', 'Cierre']);
});

it('define qué estados admiten trabajo y cuáles son finales', function (): void {
    expect(ProjectStatus::Active->allowsWork())->toBeTrue()
        ->and(ProjectStatus::Paused->allowsWork())->toBeFalse()
        ->and(ProjectStatus::Closed->allowsWork())->toBeFalse()
        ->and(ProjectStatus::Cancelled->allowsWork())->toBeFalse();

    expect(ProjectStatus::Closed->isFinal())->toBeTrue()
        ->and(ProjectStatus::Cancelled->isFinal())->toBeTrue()
        ->and(ProjectStatus::Active->isFinal())->toBeFalse()
        ->and(ProjectStatus::Paused->isFinal())->toBeFalse();
});

it('solo permite las transiciones manuales de estado acordadas', function (ProjectStatus $from, ProjectStatus $to, bool $allowed): void {
    expect($from->canChangeTo($to))->toBe($allowed);
})->with([
    'activo a pausa' => [ProjectStatus::Active, ProjectStatus::Paused, true],
    'pausa a activo' => [ProjectStatus::Paused, ProjectStatus::Active, true],
    'activo a cancelado' => [ProjectStatus::Active, ProjectStatus::Cancelled, true],
    'pausa a cancelado' => [ProjectStatus::Paused, ProjectStatus::Cancelled, true],
    'activo a cerrado (solo por aprobación de Cierre)' => [ProjectStatus::Active, ProjectStatus::Closed, false],
    'cancelado a activo' => [ProjectStatus::Cancelled, ProjectStatus::Active, false],
    'cerrado a activo' => [ProjectStatus::Closed, ProjectStatus::Active, false],
    'activo a activo' => [ProjectStatus::Active, ProjectStatus::Active, false],
]);

it('ofrece los 8 dominios de desempeño y los colores de estado de la guía', function (): void {
    expect(PerformanceDomain::cases())->toHaveCount(8)
        ->and(PerformanceDomain::Stakeholders->label())->toBe('Interesados')
        ->and(StatusColor::values())->toBe(['primary', 'primary-strong', 'neutral', 'dark', 'outline'])
        ->and(ProjectStatus::Paused->defaultColor())->toBe(StatusColor::Neutral);
});
