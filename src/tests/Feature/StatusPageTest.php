<?php

use App\Services\SystemStatusService;

function bindDatabase(bool $up): void
{
    app()->instance(
        SystemStatusService::class,
        new SystemStatusService($up ? fn () => true : fn () => throw new RuntimeException('mongodb://usuario:clave@servidor-interno:27017'))
    );
}

it('muestra la página de estado sin iniciar sesión', function () {
    bindDatabase(true);

    $this->get('/estado')
        ->assertOk()
        ->assertSee('Operativo')
        ->assertSee('Aplicación')
        ->assertSee('Base de datos')
        ->assertSee('Responde')
        ->assertSee(trim(file_get_contents(base_path('VERSION'))));
});

it('responde 503 y avisa con texto cuando la base de datos no responde', function () {
    bindDatabase(false);

    $this->get('/estado')
        ->assertStatus(503)
        ->assertSee('Con fallas')
        ->assertSee('No responde');
});

it('devuelve JSON con las claves del contrato cuando se pide', function () {
    bindDatabase(true);

    $this->getJson('/estado')
        ->assertOk()
        ->assertJsonStructure(['overall', 'components' => [['name', 'status']], 'version', 'checked_at'])
        ->assertJsonPath('overall', 'operational');
});

it('no expone datos internos cuando falla', function () {
    bindDatabase(false);

    $html = $this->get('/estado')->getContent();
    $json = $this->getJson('/estado')->getContent();

    foreach ([$html, $json] as $body) {
        expect($body)->not->toContain('mongodb://')
            ->not->toContain('clave')
            ->not->toContain('servidor-interno')
            ->not->toContain('RuntimeException');
    }
});

it('usa colores y textos accesibles: el estado no depende solo del color', function () {
    bindDatabase(false);

    $this->get('/estado')->assertSee('Con fallas')->assertSee('role="status"', false);
});

it('funciona contra la base de datos real del entorno', function () {
    $this->getJson('/estado')->assertOk()->assertJsonPath('overall', 'operational');
});
