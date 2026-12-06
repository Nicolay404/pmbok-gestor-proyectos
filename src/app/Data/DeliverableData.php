<?php

namespace App\Data;

/**
 * Datos de un entregable opcional que añade el gerente (FR-008a).
 */
final readonly class DeliverableData
{
    /**
     * @param  list<string>  $domains
     */
    public function __construct(
        public string $name,
        public ?string $description,
        public array $domains,
    ) {}
}
