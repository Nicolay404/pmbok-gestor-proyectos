<?php

use App\Http\Controllers\DiagnosticsController;
use Illuminate\Support\Facades\Route;

/*
| Rutas de diagnóstico para probar las alertas (spec 011, contracts/alertas.md).
| Solo existen si DIAGNOSTICO_TOKEN tiene valor; se lee de config() y no de env() por config:cache.
| Fuera del grupo web: sin sesión ni CSRF. Throttle de 600 por minuto.
*/
if ((string) config('metrics.diagnostics_token', '') === '') {
    return;
}

Route::middleware('throttle:600,1')->prefix('_diagnostico')->group(function (): void {
    Route::get('/error', [DiagnosticsController::class, 'error'])->name('diagnostico.error');
    Route::get('/lento', [DiagnosticsController::class, 'slow'])->name('diagnostico.slow');
});
