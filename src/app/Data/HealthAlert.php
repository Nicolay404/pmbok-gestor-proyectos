<?php

namespace App\Data;

use App\Enums\HealthStatus;

/**
 * Alerta concreta que explica por qué un proyecto está en riesgo o crítico.
 */
readonly class HealthAlert
{
    public function __construct(
        public string $code,
        public HealthStatus $severity,
        public string $message,
    ) {}
}
