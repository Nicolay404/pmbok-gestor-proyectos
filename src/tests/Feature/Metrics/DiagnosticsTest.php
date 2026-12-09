<?php

use Illuminate\Support\Facades\Route;

/**
 * Rutas de diagnóstico de las alertas (spec 011, contracts/alertas.md §Rutas de diagnóstico).
 * Se registran al arrancar solo si hay token; aquí se cargan a mano tras fijar la configuración.
 */
function registrarRutasDeDiagnostico(string $token): void
{
    config(['metrics.diagnostics_token' => $token]);
    require base_path('routes/diagnostics.php');
    app('router')->getRoutes()->refreshNameLookups();
    app('router')->getRoutes()->refreshActionLookups();
}

it('no registra las rutas sin DIAGNOSTICO_TOKEN', function () {
    config(['metrics.diagnostics_token' => '']);

    $this->get('/_diagnostico/error')->assertNotFound();
    $this->get('/_diagnostico/lento')->assertNotFound();
});

it('responde 403 con un token incorrecto o ausente', function () {
    registrarRutasDeDiagnostico('token-de-pruebas');

    $this->get('/_diagnostico/error')->assertForbidden();
    $this->get('/_diagnostico/error', ['X-Diagnostico-Token' => 'otro'])->assertForbidden();
    $this->get('/_diagnostico/lento', ['X-Diagnostico-Token' => 'otro'])->assertForbidden();
});

it('responde 500 en /error con el token correcto', function () {
    registrarRutasDeDiagnostico('token-de-pruebas');

    $this->get('/_diagnostico/error', ['X-Diagnostico-Token' => 'token-de-pruebas'])
        ->assertStatus(500);
});

it('responde 200 en /lento y espera los milisegundos pedidos', function () {
    registrarRutasDeDiagnostico('token-de-pruebas');

    $inicio = hrtime(true);
    $this->get('/_diagnostico/lento?ms=120', ['X-Diagnostico-Token' => 'token-de-pruebas'])->assertOk();

    expect((hrtime(true) - $inicio) / 1e6)->toBeGreaterThanOrEqual(110);
});

it('usa 1500 ms por defecto sin parámetro', function () {
    registrarRutasDeDiagnostico('token-de-pruebas');

    $inicio = hrtime(true);
    $this->get('/_diagnostico/lento', ['X-Diagnostico-Token' => 'token-de-pruebas'])->assertOk();

    expect((hrtime(true) - $inicio) / 1e6)->toBeGreaterThanOrEqual(1400);
});

it('rechaza con 422 un ms fuera de 0 a 3000 o no entero', function (string $ms) {
    registrarRutasDeDiagnostico('token-de-pruebas');

    $this->getJson('/_diagnostico/lento?ms='.$ms, ['X-Diagnostico-Token' => 'token-de-pruebas'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('ms');
})->with(['-1', '3001', 'abc', '1.5']);

it('declara las rutas con throttle de 600 por minuto', function () {
    registrarRutasDeDiagnostico('token-de-pruebas');

    $ruta = Route::getRoutes()->getByName('diagnostico.error');

    expect($ruta)->not->toBeNull()
        ->and($ruta->gatherMiddleware())->toContain('throttle:600,1');
});
