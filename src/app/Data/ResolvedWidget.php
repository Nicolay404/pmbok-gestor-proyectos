<?php

namespace App\Data;

/**
 * Bloque del CMI resuelto tras aplicar diseño por rol, indicadores obligatorios y preferencias del usuario (spec 010).
 */
readonly class ResolvedWidget
{
    public function __construct(
        public CmiWidgetDefinition $definition,
        public bool $visible,
        public int $span,
        public int $order,
        public bool $mandatory,
    ) {}

    public function id(): string
    {
        return $this->definition->id;
    }

    public function title(): string
    {
        return $this->definition->title;
    }

    public function component(): string
    {
        return $this->definition->component;
    }

    public function gridSpanClasses(): string
    {
        return match ($this->span) {
            4 => 'sm:col-span-2 lg:col-span-4',
            2 => 'sm:col-span-2 lg:col-span-2',
            default => 'sm:col-span-1 lg:col-span-1',
        };
    }

    public function asDefinition(): CmiWidgetDefinition
    {
        return new CmiWidgetDefinition(
            id: $this->definition->id,
            title: $this->definition->title,
            scope: $this->definition->scope,
            span: $this->span,
            order: $this->order,
            component: $this->definition->component,
        );
    }
}
