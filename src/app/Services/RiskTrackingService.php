<?php

namespace App\Services;

use App\Enums\RiskLevel;
use App\Enums\RiskStatus;
use App\Exceptions\Phases\ProjectNotActive;
use App\Models\Project;
use App\Models\Risk;
use App\Models\User;
use Illuminate\Support\Carbon;
use MongoDB\BSON\ObjectId;

/**
 * Seguimiento continuo de los riesgos del proyecto (spec 008, FR-017 y FR-018).
 * Reutiliza la colección `risks` de Planificación sin duplicar documentos.
 */
class RiskTrackingService
{
    public function __construct(
        private readonly RiskService $risks,
        private readonly AuditLogger $audit,
        private readonly MonitoringDeliverableSync $sync,
    ) {}

    /**
     * Registra una revisión de seguimiento sobre un riesgo existente.
     *
     * @param  array<string, mixed>  $data  `status`, `triggers`, `note`, `probability`, `impact`, `materialized_on`, `materialization_notes`.
     *
     * @throws ProjectNotActive
     */
    public function recordFollowup(Risk $risk, array $data, User $actor): Risk
    {
        $project = $risk->project;
        if ($project === null || ! $project->status->allowsWork()) {
            throw new ProjectNotActive;
        }

        $previousStatus = $risk->trackingStatus();
        $newStatus = RiskStatus::from((string) $data['status']);

        $probability = isset($data['probability']) && $data['probability'] !== ''
            ? (int) $data['probability']
            : $risk->probability;
        $impact = isset($data['impact']) && $data['impact'] !== ''
            ? (int) $data['impact']
            : $risk->impact;
        $severity = Risk::severityFor($probability, $impact);

        $triggers = array_key_exists('triggers', $data)
            ? $this->nullableText($data['triggers'])
            : $risk->triggers;

        $materializedOn = $newStatus === RiskStatus::Materialized && ! empty($data['materialized_on'])
            ? Carbon::parse((string) $data['materialized_on'])->startOfDay()
            : $risk->materialized_on;

        $materializationNotes = $newStatus === RiskStatus::Materialized
            ? $this->nullableText($data['materialization_notes'] ?? $risk->materialization_notes)
            : $risk->materialization_notes;

        $before = [
            'status' => $previousStatus->value,
            'probability' => $risk->probability,
            'impact' => $risk->impact,
            'severity' => $risk->severity,
            'triggers' => $risk->triggers,
            'materialized_on' => $risk->materialized_on?->toDateString(),
        ];

        $history = $risk->followupHistory();
        $history[] = [
            'id' => (string) new ObjectId,
            'recorded_at' => now()->toIso8601String(),
            'recorded_by' => (string) $actor->getKey(),
            'recorded_by_name' => $actor->name,
            'previous_status' => $previousStatus->value,
            'new_status' => $newStatus->value,
            'triggers' => $triggers,
            'note' => trim((string) ($data['note'] ?? '')),
            'probability' => $probability,
            'impact' => $impact,
            'materialized_on' => $newStatus === RiskStatus::Materialized ? $materializedOn?->toDateString() : null,
        ];

        $risk->fill([
            'status' => $newStatus->value,
            'probability' => $probability,
            'impact' => $impact,
            'severity' => $severity,
            'triggers' => $triggers,
            'materialized_on' => $materializedOn,
            'materialization_notes' => $materializationNotes,
            'last_reviewed_at' => now(),
            'followups' => $history,
            'updated_by' => (string) $actor->getKey(),
        ])->save();

        $action = $newStatus === RiskStatus::Materialized && $previousStatus !== RiskStatus::Materialized
            ? 'risk.materialized'
            : 'risk.followup_recorded';

        $this->audit->record($action, 'risk', (string) $risk->getKey(), $before, [
            'status' => $newStatus->value,
            'probability' => $probability,
            'impact' => $impact,
            'severity' => $severity,
            'triggers' => $triggers,
            'materialized_on' => $materializedOn?->toDateString(),
            'materialization_notes' => $materializationNotes,
        ], $actor);

        $this->sync->sync($project, $actor);

        return $risk->fresh() ?? $risk;
    }

    /**
     * Resumen de seguimiento de riesgos para vistas y contratos de specs 009 y 010.
     *
     * @return array{total: int, reviewed: int, high_open: int, by_status: array<string, int>}
     */
    public function summaryFor(Project $project): array
    {
        $byStatus = [];
        foreach (RiskStatus::cases() as $status) {
            $byStatus[$status->value] = 0;
        }

        $risks = $this->risks->forProject($project);
        $reviewed = 0;
        $highOpen = 0;

        foreach ($risks as $risk) {
            $status = $risk->trackingStatus();
            $byStatus[$status->value]++;

            if ($risk->last_reviewed_at !== null) {
                $reviewed++;
            }

            if ($status->isOpen() && $risk->level === RiskLevel::High) {
                $highOpen++;
            }
        }

        return [
            'total' => $risks->count(),
            'reviewed' => $reviewed,
            'high_open' => $highOpen,
            'by_status' => $byStatus,
        ];
    }

    private function nullableText(mixed $value): ?string
    {
        $text = is_string($value) ? trim($value) : '';

        return $text === '' ? null : $text;
    }
}
