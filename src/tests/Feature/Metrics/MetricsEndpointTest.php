<?php

use App\Services\MetricsRegistry;
use Prometheus\Storage\InMemory;

beforeEach(function () {
    $this->metrics = new MetricsRegistry(new InMemory);
    $this->app->instance(MetricsRegistry::class, $this->metrics);
    config(['metrics.token' => '']);
});

it('expone las métricas en el formato de Prometheus sin token en desarrollo', function () {
    $this->get('/estado');

    $response = $this->get('/metrics');

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/plain; version=0.0.4; charset=utf-8');

    expect($response->getContent())
        ->toContain('# HELP pmbok_http_request_duration_seconds')
        ->toContain('# TYPE pmbok_http_request_duration_seconds histogram')
        ->toContain('route="estado",method="GET",status="200",le="1"}');
});

it('no registra la propia petición a /metrics', function () {
    $this->get('/metrics')->assertOk();
    $content = $this->get('/metrics')->getContent();

    expect($content)->not->toContain('route="metrics"');
});

it('no crea sesión ni cookies', function () {
    $this->get('/metrics')->assertOk()->assertHeaderMissing('Set-Cookie');
});

it('cierra el endpoint en producción si METRICS_TOKEN está vacío', function () {
    $this->app['env'] = 'production';

    $this->get('/metrics')->assertForbidden();
});

it('rechaza con 403 sin token cuando METRICS_TOKEN está definido', function () {
    config(['metrics.token' => 'secreto-de-pruebas']);

    $this->get('/metrics')->assertForbidden();
});

it('rechaza con 403 con un token incorrecto', function () {
    config(['metrics.token' => 'secreto-de-pruebas']);

    $this->withToken('otro-token')->get('/metrics')->assertForbidden();
});

it('acepta el token correcto en la cabecera Authorization', function () {
    config(['metrics.token' => 'secreto-de-pruebas']);

    $this->withToken('secreto-de-pruebas')->get('/metrics')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; version=0.0.4; charset=utf-8');
});
