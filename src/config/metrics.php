<?php

/*
| Métricas de la aplicación para Prometheus (spec 011, contracts/metricas.md y data-model.md §1).
*/

return [

    // Si es false, el middleware no registra nada; /metrics sigue respondiendo.
    'enabled' => (bool) env('METRICS_ENABLED', true),

    // Token que exige /metrics en la cabecera Authorization: Bearer. Vacío: sin token (desarrollo).
    'token' => (string) env('METRICS_TOKEN', ''),

    // Token de las rutas de diagnóstico de las alertas. Vacío: las rutas no se registran.
    'diagnostics_token' => (string) env('DIAGNOSTICO_TOKEN', ''),

    // Límites de los buckets del histograma, en segundos (incluye 1, que usa la alerta de latencia).
    'buckets' => [0.001, 0.0025, 0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1, 2.5, 5, 10],

    // Rutas que no se registran (patrones de Request::is()).
    'excluded_paths' => ['metrics', 'up', 'build/*'],

];
