<?php

namespace App\Services\Planning;

use App\Enums\OwnerType;
use App\Enums\StakeholderStatus;
use App\Exceptions\Planning\InvalidOwner;
use App\Models\Project;
use App\Models\Stakeholder;
use App\Models\TeamMember;

/**
 * Resuelve el responsable de un riesgo o una comunicación (research R10 y R12): un miembro del equipo sin baja o un
 * interesado activo del mismo proyecto. Se guarda como `{type, id, name}` con el nombre copiado.
 */
class OwnerResolver
{
    /**
     * @param  string  $value  `team_member:{id}` o `stakeholder:{id}`.
     * @param  array{type: string, id: string, name: string}|null  $current  Responsable ya guardado: si no cambia, se conserva aunque ya no esté activo.
     * @return array{type: string, id: string, name: string}
     *
     * @throws InvalidOwner
     */
    public function resolve(Project $project, string $value, ?array $current = null): array
    {
        [$rawType, $id] = array_pad(explode(':', $value, 2), 2, '');
        $type = OwnerType::tryFrom($rawType);

        if ($type === null || $id === '') {
            throw new InvalidOwner;
        }

        if ($current !== null && $current['type'] === $type->value && $current['id'] === $id) {
            return $current;
        }

        $name = match ($type) {
            OwnerType::TeamMember => $this->teamMemberName($project, $id),
            OwnerType::Stakeholder => $this->stakeholderName($project, $id),
        };

        return ['type' => $type->value, 'id' => $id, 'name' => $name];
    }

    private function teamMemberName(Project $project, string $id): string
    {
        $member = TeamMember::query()->where('project_id', $project->getProjectId())->find($id);

        if (! $member instanceof TeamMember || $member->hasLeft()) {
            throw new InvalidOwner;
        }

        return $member->name;
    }

    private function stakeholderName(Project $project, string $id): string
    {
        $stakeholder = Stakeholder::query()
            ->where('project_id', $project->getProjectId())
            ->where('status', StakeholderStatus::Active->value)
            ->find($id);

        if (! $stakeholder instanceof Stakeholder) {
            throw new InvalidOwner;
        }

        return $stakeholder->name;
    }
}
