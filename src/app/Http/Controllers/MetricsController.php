<?php

namespace App\Http\Controllers;

use App\Services\MetricsRegistry;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Exposición de las métricas para Prometheus (spec 011, contracts/metricas.md).
 *
 * Se registra fuera del grupo web: sin sesión, cookies ni CSRF. Si METRICS_TOKEN está definido,
 * exige la cabecera Authorization: Bearer con ese valor.
 * En producción, un token vacío cierra el endpoint (403).
 */
class MetricsController extends Controller
{
    public function __invoke(Request $request, MetricsRegistry $metrics): Response
    {
        $token = (string) config('metrics.token', '');

        // En producción el token es obligatorio: sin él, el endpoint se cierra en lugar de abrirse.
        if (($token === '' && app()->isProduction()) || ($token !== '' && ! hash_equals($token, (string) $request->bearerToken()))) {
            return response('', 403);
        }

        return response($metrics->render(), 200, ['Content-Type' => MetricsRegistry::CONTENT_TYPE]);
    }
}
