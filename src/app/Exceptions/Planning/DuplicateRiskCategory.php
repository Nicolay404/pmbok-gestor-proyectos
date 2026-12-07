<?php

namespace App\Exceptions\Planning;

/**
 * Nombre repetido en el catálogo, sin distinguir mayúsculas ni tildes (FR-020).
 */
class DuplicateRiskCategory extends PlanningException
{
    public function __construct(string $message = 'Ya existe una categoría de riesgo con ese nombre.')
    {
        parent::__construct($message);
    }
}
