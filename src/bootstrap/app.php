<?php

use App\Http\Controllers\MetricsController;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\RecordRequestMetrics;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // /metrics va fuera del grupo web: sin sesión, cookies ni CSRF (spec 011, contracts/metricas.md).
        then: function (): void {
            Route::get('/metrics', MetricsController::class)->name('metrics');
            require __DIR__.'/../routes/diagnostics.php';
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Primero de la pila global: mide toda la petición, incluidas las respuestas de error (spec 011).
        $middleware->prepend(RecordRequestMetrics::class);

        $middleware->alias([
            'active' => EnsureUserIsActive::class,
        ]);

        $middleware->redirectGuestsTo(fn (Request $request): string => route('login'));
        $middleware->redirectUsersTo(fn (Request $request): string => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
