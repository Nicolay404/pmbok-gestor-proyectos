<?php

namespace App\Services;

use App\Data\ApprovalData;
use App\Enums\Phase;
use App\Exceptions\Initiation\StakeholderInactive;
use App\Models\Project;
use App\Models\Stakeholder;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

/**
 * Aprobación de un paso de fase ligada a un interesado activo del proyecto (FR-017, research R5).
 * Copia su nombre y rol, delega en el motor de la spec 003 y marca al interesado como usado (research R10).
 * Desde la spec 006, la aprobación favorable de Planificación congela las líneas base en el mismo acto (ADR-006).
 * Desde la spec 009, la aprobación favorable de Cierre sincroniza antes los entregables de la fase.
 */
class PhaseApprovalService
{
    public function __construct(
        private readonly PhaseEngine $engine,
        private readonly StakeholderService $stakeholders,
        private readonly BaselineService $baselines,
        private readonly ClosingDeliverableSync $closing,
    ) {}

    public function record(
        Project $project,
        int $version,
        Stakeholder $approver,
        bool $approved,
        Carbon $on,
        string $comment,
        ?UploadedFile $attachment,
        User $by,
    ): Project {
        if ($approver->getProjectId() !== $project->getProjectId() || ! $approver->isActive()) {
            throw new StakeholderInactive;
        }

        // Spec 009 (research R3): los entregables de Cierre se sincronizan justo antes de decidir, para no cerrar con datos viejos.
        if ($approved && $project->current_phase === Phase::Closing) {
            $loaded = $project->version;
            $this->closing->sync($project, $by);
            $project = $project->fresh() ?? $project;

            // La sincronización sube la versión del proyecto: se acepta la enviada solo si era la que se leyó al empezar.
            if ($version === $loaded) {
                $version = $project->version;
            }
        }

        $approve = fn (): Project => $this->engine->recordApproval($project, $version, new ApprovalData(
            approved: $approved,
            approverName: $approver->name,
            approverRole: $approver->role,
            approvedOn: $on,
            comment: $comment,
            attachment: $attachment,
            stakeholderId: (string) $approver->getKey(),
        ), $by);

        $result = $approved && $project->current_phase === Phase::Planning
            ? $this->baselines->freezeWith($project, $by, $approve)
            : $approve();

        $this->stakeholders->markUsed($approver);

        return $result;
    }
}
