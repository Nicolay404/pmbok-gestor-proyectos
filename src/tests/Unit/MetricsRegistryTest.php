<?php

use App\Services\MetricsRegistry;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Log;
use Prometheus\Storage\Adapter;
use Prometheus\Storage\InMemory;
use Symfony\Component\HttpFoundation\Response;

function metricsRequest(string $method, string $uri, ?string $routeUri = null): Request
{
    $request = Request::create($uri, $method);

    if ($routeUri !== null) {
        $route = new Route([$method === 'GET' ? 'GET' : $method], $routeUri, fn () => 'ok');
        $request->setRouteResolver(fn () => $route);
    }

    return $request;
}

it('usa la plantilla de la ruta y no la URL con identificadores', function () {
    $labels = (new MetricsRegistry(new InMemory))->labels(
        metricsRequest('GET', '/proyectos/6650c0ffee', 'proyectos/{project}'),
        new Response('', 200),
    );

    expect($labels)->toBe(['proyectos/{project}', 'GET', '200']);
});

it('marca unmatched cuando la petición no tiene ruta', function () {
    $labels = (new MetricsRegistry(new InMemory))->labels(metricsRequest('GET', '/no-existe'), new Response('', 404));

    expect($labels)->toBe(['unmatched', 'GET', '404']);
});

it('normaliza los métodos fuera de la lista a OTHER', function (string $method, string $expected) {
    $labels = (new MetricsRegistry(new InMemory))->labels(metricsRequest($method, '/estado'), new Response('', 405));

    expect($labels[1])->toBe($expected);
})->with([
    ['GET', 'GET'],
    ['POST', 'POST'],
    ['PUT', 'PUT'],
    ['PATCH', 'PATCH'],
    ['DELETE', 'DELETE'],
    ['HEAD', 'HEAD'],
    ['OPTIONS', 'OPTIONS'],
    ['PURGE', 'OTHER'],
    ['PROPFIND', 'OTHER'],
]);

it('usa el código exacto de la respuesta como estado', function () {
    $labels = (new MetricsRegistry(new InMemory))->labels(metricsRequest('POST', '/x', 'x'), new Response('', 503));

    expect($labels[2])->toBe('503');
});

it('registra la observación en el histograma con los buckets del contrato', function () {
    $registry = new MetricsRegistry(new InMemory);

    $registry->observe(metricsRequest('GET', '/proyectos/1', 'proyectos/{project}'), new Response('', 200), 0.2);

    $output = $registry->render();

    expect($output)
        ->toContain('# TYPE pmbok_http_request_duration_seconds histogram')
        ->toContain('pmbok_http_request_duration_seconds_count{route="proyectos/{project}",method="GET",status="200"} 1')
        ->toContain('pmbok_http_request_duration_seconds_bucket{route="proyectos/{project}",method="GET",status="200",le="0.1"} 0')
        ->toContain('pmbok_http_request_duration_seconds_bucket{route="proyectos/{project}",method="GET",status="200",le="0.25"} 1')
        ->toContain('le="1"')
        ->toContain('le="10"')
        ->toContain('le="+Inf"');
});

it('no lanza excepción y deja un aviso si el almacenamiento falla al registrar', function () {
    Log::spy();
    $storage = Mockery::mock(Adapter::class);
    $storage->shouldReceive('updateHistogram')->andThrow(new RuntimeException('apcu no disponible'));

    (new MetricsRegistry($storage))->observe(metricsRequest('GET', '/estado', 'estado'), new Response('', 200), 0.01);

    Log::shouldHaveReceived('warning')->once();
});

it('devuelve un cuerpo vacío y deja un aviso si el almacenamiento falla al leer', function () {
    Log::spy();
    $storage = Mockery::mock(Adapter::class);
    $storage->shouldReceive('collect')->andThrow(new RuntimeException('apcu no disponible'));

    expect((new MetricsRegistry($storage))->render())->toBe('');

    Log::shouldHaveReceived('warning')->once();
});

it('usa APCu por defecto y no rompe si la extensión no está disponible', function () {
    Log::spy();
    $registry = new MetricsRegistry;

    $registry->observe(metricsRequest('GET', '/estado', 'estado'), new Response('', 200), 0.01);

    expect($registry->render())->toBeString();
});
