<?php

it('arranca la aplicación con la configuración en español', function () {
    expect(config('app.locale'))->toBe('es')
        ->and(config('database.default'))->toBe('mongodb');
});
