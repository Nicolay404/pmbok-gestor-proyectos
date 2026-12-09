<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Log;
use Prometheus\CollectorRegistry;
use Prometheus\RenderTextFormat;
use Prometheus\Storage\Adapter;
use Prometheus\Storage\APCng;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Registro de la métrica de duración de las peticiones HTTP (spec 011, contracts/metricas.md).
 *
 * Envuelve promphp/prometheus_client_php. Por defecto guarda los contadores en APCu (adaptador APCng);
 * los tests inyectan otro adaptador. Ningún fallo del almacenamiento llega a la petición (FR-004).
 */
class MetricsRegistry
{
    public const NAMESPACE = 'pmbok';

    public const NAME = 'http_request_duration_seconds';

    public const HELP = 'Duración de las peticiones HTTP por ruta, método y código.';

    public const CONTENT_TYPE = 'text/plain; version=0.0.4; charset=utf-8';

    public const UNMATCHED_ROUTE = 'unmatched';

    public const OTHER_METHOD = 'OTHER';

    /** @var list<string> */
    public const METHODS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'];

    /** @var list<float> */
    public const DEFAULT_BUCKETS = [0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1.0, 2.5, 5.0, 10.0];

    private ?CollectorRegistry $registry = null;

    public function __construct(private ?Adapter $storage = null) {}

    /**
     * Registra una petición atendida. Captura cualquier error y deja un aviso en el log.
     */
    public function observe(Request $request, Response $response, float $seconds): void
    {
        try {
            $this->registry()
                ->getOrRegisterHistogram(self::NAMESPACE, self::NAME, self::HELP, ['route', 'method', 'status'], $this->buckets())
                ->observe($seconds, $this->labels($request, $response));
        } catch (Throwable $exception) {
            Log::warning('No se pudo registrar la métrica de la petición.', ['exception' => $exception->getMessage()]);
        }
    }

    /**
     * Texto en el formato de exposición de Prometheus; vacío si el almacenamiento no responde.
     */
    public function render(): string
    {
        try {
            return (new RenderTextFormat)->render($this->registry()->getMetricFamilySamples());
        } catch (Throwable $exception) {
            Log::warning('No se pudieron leer las métricas.', ['exception' => $exception->getMessage()]);

            return '';
        }
    }

    /**
     * Etiquetas normalizadas en el orden route, method, status (research R5).
     *
     * @return array{0: string, 1: string, 2: string}
     */
    public function labels(Request $request, Response $response): array
    {
        $route = $request->route();
        $method = strtoupper($request->getMethod());

        return [
            $route instanceof Route ? $route->uri() : self::UNMATCHED_ROUTE,
            in_array($method, self::METHODS, true) ? $method : self::OTHER_METHOD,
            (string) $response->getStatusCode(),
        ];
    }

    /**
     * @return list<float>
     */
    private function buckets(): array
    {
        $buckets = config('metrics.buckets', self::DEFAULT_BUCKETS);

        return is_array($buckets) ? array_values(array_map('floatval', $buckets)) : self::DEFAULT_BUCKETS;
    }

    private function registry(): CollectorRegistry
    {
        return $this->registry ??= new CollectorRegistry($this->storage ??= new APCng, false);
    }
}
