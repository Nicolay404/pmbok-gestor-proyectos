<?php

namespace App\Data;

/**
 * Definición de un bloque (widget) del CMI dentro del catálogo reutilizable (guía de diseño §6, spec 005 y 010).
 */
readonly class CmiWidgetDefinition
{
    public function __construct(
        public string $id,
        public string $title,
        public string $scope,
        public int $span,
        public int $order,
        public string $component,
    ) {}

    public function gridSpanClasses(): string
    {
        return match ($this->span) {
            4 => 'sm:col-span-2 lg:col-span-4',
            2 => 'sm:col-span-2 lg:col-span-2',
            default => 'sm:col-span-1 lg:col-span-1',
        };
    }
}
