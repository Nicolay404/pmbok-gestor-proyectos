<?php

namespace App\Services;

use App\Exceptions\Phases\ProjectNotActive;
use App\Exceptions\Planning\MemberInUse;
use App\Models\Communication;
use App\Models\Project;
use App\Models\RaciAssignment;
use App\Models\Risk;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Equipo del proyecto (FR-017, research R11): miembros con alta y baja. Son datos del proyecto, no usuarios del sistema.
 * Se editan en cualquier fase con el proyecto Activo, también con las líneas base congeladas (FR-023).
 */
class TeamService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly PlanningDeliverableSync $sync,
    ) {}

    /**
     * Miembros del proyecto por nombre; por defecto, sin los que ya salieron.
     *
     * @return Collection<int, TeamMember>
     */
    public function forProject(Project $project, bool $includeLeft = false): Collection
    {
        $query = TeamMember::query()->where('project_id', $project->getProjectId())->orderBy('name');

        if (! $includeLeft) {
            $query->whereNull('left_on');
        }

        return $query->get()->values();
    }

    /**
     * Miembros sin baja, para elegir responsables (contrato para las specs 007 y 010).
     *
     * @return Collection<int, TeamMember>
     */
    public function activeFor(Project $project): Collection
    {
        return $this->forProject($project);
    }

    /**
     * @param  array<string, mixed>  $data  `name`, `role`, `email`, `allocation` y `joined_on`.
     *
     * @throws ProjectNotActive
     */
    public function create(Project $project, array $data, User $actor): TeamMember
    {
        $this->ensureActive($project);

        $member = TeamMember::query()->create($this->editable($data) + [
            'project_id' => $project->getProjectId(),
            'left_on' => null,
            'created_by' => (string) $actor->getKey(),
        ]);

        $this->audit->record('team_member.created', 'team_member', (string) $member->getKey(), null, $this->auditView($member), $actor);
        $this->sync->sync($project, $actor);

        return $member;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(TeamMember $member, array $data, User $actor): TeamMember
    {
        $project = $this->projectOf($member);
        $before = $this->auditView($member);

        $member->fill($this->editable($data))->save();

        $this->audit->record('team_member.updated', 'team_member', (string) $member->getKey(), $before, $this->auditView($member), $actor);
        $this->sync->sync($project, $actor);

        return $member;
    }

    /**
     * Da de baja al miembro: deja de recibir asignaciones nuevas y las que tiene se conservan (FR-017).
     */
    public function leave(TeamMember $member, Carbon $on, User $actor): TeamMember
    {
        $project = $this->projectOf($member);
        $before = $this->auditView($member);

        $member->fill(['left_on' => $on->copy()->startOfDay()])->save();

        $this->audit->record('team_member.left', 'team_member', (string) $member->getKey(), $before, $this->auditView($member), $actor);
        $this->sync->sync($project, $actor);

        return $member;
    }

    /**
     * Elimina al miembro solo si ninguna asignación, riesgo ni comunicación lo referencia.
     *
     * @throws MemberInUse
     */
    public function delete(TeamMember $member, User $actor): void
    {
        $project = $this->projectOf($member);
        $id = (string) $member->getKey();

        $referenced = RaciAssignment::query()->where('member_id', $id)->exists()
            || Risk::query()->where('project_id', $project->getProjectId())->where('owner.type', 'team_member')->where('owner.id', $id)->exists()
            || Communication::query()->where('project_id', $project->getProjectId())->where('owner.type', 'team_member')->where('owner.id', $id)->exists();

        if ($referenced) {
            throw new MemberInUse;
        }

        $before = $this->auditView($member);
        $member->delete();

        $this->audit->record('team_member.deleted', 'team_member', $id, $before, null, $actor);
        $this->sync->sync($project, $actor);
    }

    private function projectOf(TeamMember $member): Project
    {
        $project = $member->project;

        if ($project === null) {
            throw new ProjectNotActive;
        }

        $this->ensureActive($project);

        return $project;
    }

    private function ensureActive(Project $project): void
    {
        if (! $project->status->allowsWork()) {
            throw new ProjectNotActive;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function editable(array $data): array
    {
        $email = isset($data['email']) ? trim((string) $data['email']) : '';

        return [
            'name' => trim((string) $data['name']),
            'role' => trim((string) $data['role']),
            'email' => $email === '' ? null : $email,
            'allocation' => (int) $data['allocation'],
            'joined_on' => Carbon::parse((string) $data['joined_on'])->startOfDay(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function auditView(TeamMember $member): array
    {
        return [
            'project_id' => $member->project_id,
            'name' => $member->name,
            'role' => $member->role,
            'email' => $member->email,
            'allocation' => $member->allocation,
            'joined_on' => $member->joined_on->toDateString(),
            'left_on' => $member->left_on?->toDateString(),
        ];
    }
}
