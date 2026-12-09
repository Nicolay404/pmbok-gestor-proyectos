<?php

namespace App\Http\Middleware;

use App\Services\MetricsRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware global que mide la duración de cada petición (spec 011, contracts/metricas.md).
 *
 * Va el primero de la pila global, así recibe también las respuestas que genera el manejador de
 * excepciones (4xx y 5xx). No registra /metrics, /up ni build/*.
 */
class RecordRequestMetrics
{
    public function __construct(private readonly MetricsRegistry $metrics) {}

    public function handle(Request $request, Closure $next): Response
    {
        $start = hrtime(true);

        /** @var Response $response */
        $response = $next($request);

        if ($this->shouldRecord($request)) {
            $this->metrics->observe($request, $response, (hrtime(true) - $start) / 1e9);
        }

        return $response;
    }

    private function shouldRecord(Request $request): bool
    {
        if (! config('metrics.enabled', true)) {
            return false;
        }

        /** @var list<string> $excluded */
        $excluded = config('metrics.excluded_paths', []);

        return $excluded === [] || ! $request->is(...$excluded);
    }
}
