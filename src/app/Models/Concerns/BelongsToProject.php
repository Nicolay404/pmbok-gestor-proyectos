<?php

namespace App\Models\Concerns;

use App\Models\Project;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lo común de los registros de la planificación que pertenecen a un proyecto: el contrato `ProjectScoped` y la relación.
 *
 * @property string $project_id
 * @property-read Project|null $project
 */
trait BelongsToProject
{
    public function getProjectId(): string
    {
        return (string) $this->project_id;
    }

    public function getProjectManagerId(): ?string
    {
        return $this->project?->getProjectManagerId();
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}
