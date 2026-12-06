<?php

namespace App\Contracts;

/**
 * Contrato reutilizable para cualquier recurso perteneciente a un proyecto (spec 003+).
 */
interface ProjectScoped
{
    public function getProjectId(): string;

    public function getProjectManagerId(): ?string;
}
