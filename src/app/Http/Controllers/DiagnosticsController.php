<?php

namespace App\Http\Controllers;

use App\Http\Requests\SlowDiagnosticRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Respuestas controladas para probar las alertas de producción (spec 011, contracts/alertas.md).
 * Las rutas solo existen con DIAGNOSTICO_TOKEN y exigen la cabecera X-Diagnostico-Token.
 */
class DiagnosticsController extends Controller
{
    public function error(Request $request): Response
    {
        if (! $this->tokenIsValid($request)) {
            return response('', 403);
        }

        return response('Error de diagnóstico', 500);
    }

    public function slow(SlowDiagnosticRequest $request): Response
    {
        if (! $this->tokenIsValid($request)) {
            return response('', 403);
        }

        usleep($request->milliseconds() * 1000);

        return response('ok');
    }

    private function tokenIsValid(Request $request): bool
    {
        $token = (string) config('metrics.diagnostics_token', '');

        return $token !== '' && hash_equals($token, (string) $request->header('X-Diagnostico-Token'));
    }
}
