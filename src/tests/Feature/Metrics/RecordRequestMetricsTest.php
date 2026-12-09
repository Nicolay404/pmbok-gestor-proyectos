<?php

use App\Services\MetricsRegistry;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Prometheus\Storage\Adapter;
use Prometheus\Storage\InMemory;

beforeEach(function () {
    $this->metrics = new MetricsRegistry(new InMemory);
    $this->app->instance(MetricsRegistry::class, $this->metrics);

    Route::get('/_pruebas/elementos/{item}', fn (string $item) => "ok {$item}");
    Route::get('/_pruebas/falla', fn () => throw new RuntimeException('falla de prueba'));
});

function metricsCount(string $route, string $method, string $status): string
{
    return "pmbok_http_request_duration_seconds_count{route=\"{$route}\",method=\"{$method}\",status=\"{$status}\"} 1";
}

it('registra la plantilla de una ruta con parámetro', function () {
    $this->get('/_pruebas/elementos/6650c0ffee')->assertOk();

    expect($this->metrics->render())
        ->toContain(metricsCount('_pruebas/elementos/{item}', 'GET', '200'))
        ->not->toContain('6650c0ffee');
});

it('registra una ruta inexistente como unmatched con 404', function () {
    $this->get('/no-existe-esta-ruta')->assertNotFound();

    expect($this->metrics->render())->toContain(metricsCount('unmatched', 'GET', '404'));
});

it('registra el 500 que genera el manejador de excepciones', function () {
    $this->get('/_pruebas/falla')->assertStatus(500);

    expect($this->metrics->render())->toContain(metricsCount('_pruebas/falla', 'GET', '500'));
});

it('registra un método no estándar como OTHER', function () {
    $this->call('PURGE', '/estado');

    expect($this->metrics->render())->toContain('method="OTHER"');
});

it('no registra las rutas excluidas', function (string $uri) {
    $this->get($uri);

    expect($this->metrics->render())->not->toContain('pmbok_http_request_duration_seconds_count');
})->with(['/up', '/metrics', '/build/assets/app.js']);

it('no registra nada si las métricas están desactivadas', function () {
    config(['metrics.enabled' => false]);

    $this->get('/_pruebas/elementos/1')->assertOk();

    expect($this->metrics->render())->not->toContain('pmbok_http_request_duration_seconds_count');
});

it('responde igual y deja un aviso si falla el registro', function () {
    Log::spy();
    $storage = Mockery::mock(Adapter::class);
    $storage->shouldReceive('updateHistogram')->andThrow(new RuntimeException('apcu no disponible'));
    $this->app->instance(MetricsRegistry::class, new MetricsRegistry($storage));

    $this->get('/_pruebas/elementos/7')->assertOk()->assertSee('ok 7');

    Log::shouldHaveReceived('warning')->once();
});
