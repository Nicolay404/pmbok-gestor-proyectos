<?php

use App\Services\SystemStatusService;

function componentStatus(array $status, string $name): string
{
    foreach ($status['components'] as $component) {
        if ($component['name'] === $name) {
            return $component['status'];
        }
    }

    return 'missing';
}

it('informa operativo cuando la base de datos responde', function () {
    $service = new SystemStatusService(fn () => true);

    $status = $service->check();

    expect($status['overall'])->toBe('operational')
        ->and(componentStatus($status, 'app'))->toBe('up')
        ->and(componentStatus($status, 'database'))->toBe('up');
});

it('informa con fallas cuando el ping a la base de datos lanza una excepción', function () {
    $service = new SystemStatusService(fn () => throw new RuntimeException('mongodb://usuario:clave@host'));

    $status = $service->check();

    expect($status['overall'])->toBe('degraded')
        ->and(componentStatus($status, 'app'))->toBe('up')
        ->and(componentStatus($status, 'database'))->toBe('down');
});

it('no filtra el mensaje de la excepción en el estado', function () {
    $service = new SystemStatusService(fn () => throw new RuntimeException('mongodb://usuario:clave@host'));

    expect(json_encode($service->check()))->not->toContain('clave')->not->toContain('mongodb://');
});

it('toma la versión del archivo VERSION', function () {
    $service = new SystemStatusService(fn () => true);

    expect($service->check()['version'])->toBe(trim(file_get_contents(base_path('VERSION'))));
});

it('registra la fecha de la comprobación en formato ISO 8601', function () {
    $service = new SystemStatusService(fn () => true);

    $checkedAt = $service->check()['checked_at'];

    expect(DateTimeImmutable::createFromFormat(DATE_ATOM, $checkedAt))->not->toBeFalse();
});
