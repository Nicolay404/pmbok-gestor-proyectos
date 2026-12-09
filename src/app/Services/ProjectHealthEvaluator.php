<?php

namespace App\Services;

use App\Data\HealthAlert;
use App\Enums\HealthStatus;
use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Enums\TransitionType;
use App\Models\Project;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Calcula los días en la fase actual y evalúa el semáforo de salud básico del proyecto
 * con umbrales predeterminados (config/cmi.php, ADR-005).
 */
class ProjectHealthEvaluator
{
    private int $phaseDaysWarning;

    private int $phaseDaysCritical;

    private int $scheduleWarningDays;

    public function __construct(
        ?int $phaseDaysWarning = null,
        ?int $phaseDaysCritical = null,
        ?int $scheduleWarningDays = null,
    ) {
        $configured = ($phaseDaysWarning === null || $phaseDaysCritical === null || $scheduleWarningDays === null)
            ? $this->resolveConfiguredThresholds()
            : null;

        $this->phaseDaysWarning = $phaseDaysWarning ?? ($configured['phase_days_warning'] ?? (int) config('cmi.thresholds.phase_days_warning', 15));
        $this->phaseDaysCritical = $phaseDaysCritical ?? ($configured['phase_days_critical'] ?? (int) config('cmi.thresholds.phase_days_critical', 30));
        $this->scheduleWarningDays = $scheduleWarningDays ?? ($configured['schedule_warning_days'] ?? (int) config('cmi.thresholds.schedule_warning_days', 7));
    }

    /**
     * @return array{phase_days_warning: int, phase_days_critical: int, schedule_warning_days: int}|null
     */
    private function resolveConfiguredThresholds(): ?array
    {
        try {
            return app(KpiSettingsService::class)->operationalThresholds();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Determina la fecha de ingreso a la fase actual y los días calendario transcurridos.
     *
     * @return array{entered_at: Carbon, days: int}
     */
    public function daysInCurrentPhase(Project $project, ?CarbonInterface $asOf = null): array
    {
        $now = $asOf !== null ? Carbon::instance($asOf) : now();
        $enteredAt = $this->resolvePhaseEntryDate($project, $now);
        $referenceDate = $this->resolveReferenceDate($project, $now);

        $enteredDay = $enteredAt->copy()->startOfDay();
        $referenceDay = $referenceDate->copy()->startOfDay();

        $days = $referenceDay->lessThan($enteredDay)
            ? 0
            : (int) $enteredDay->diffInDays($referenceDay);

        return [
            'entered_at' => $enteredAt,
            'days' => $days,
        ];
    }

    /**
     * Evalúa el semáforo general y construye la lista priorizada de alertas activas.
     *
     * @return array{health: HealthStatus, alerts: list<HealthAlert>, entered_at: Carbon, days: int}
     */
    public function evaluate(Project $project, ?User $manager = null, ?CarbonInterface $asOf = null): array
    {
        $now = $asOf !== null ? Carbon::instance($asOf) : now();
        $duration = $this->daysInCurrentPhase($project, $now);
        $days = $duration['days'];

        if ($project->status === ProjectStatus::Closed) {
            return [
                'health' => HealthStatus::Green,
                'alerts' => [],
                'entered_at' => $duration['entered_at'],
                'days' => $days,
            ];
        }

        $alerts = [];

        if ($project->status === ProjectStatus::Cancelled) {
            $alerts[] = new HealthAlert(
                code: 'project_cancelled',
                severity: HealthStatus::Red,
                message: 'Proyecto cancelado.',
            );
        } elseif ($project->status === ProjectStatus::Paused) {
            $alerts[] = new HealthAlert(
                code: 'project_paused',
                severity: HealthStatus::Amber,
                message: 'Proyecto en pausa administrativa.',
            );
        } else {
            $alerts = $this->evaluateActiveProject($project, $manager, $days, $now);
        }

        usort(
            $alerts,
            static fn (HealthAlert $a, HealthAlert $b): int => $a->severity->severityOrder() <=> $b->severity->severityOrder(),
        );

        return [
            'health' => $this->resolveOverallHealth($alerts),
            'alerts' => $alerts,
            'entered_at' => $duration['entered_at'],
            'days' => $days,
        ];
    }

    /**
     * @return list<HealthAlert>
     */
    private function evaluateActiveProject(Project $project, ?User $manager, int $daysInPhase, Carbon $now): array
    {
        $alerts = [];
        $resolvedManager = $manager ?? $project->manager;

        if ($resolvedManager === null || ! $resolvedManager->isActive()) {
            $alerts[] = new HealthAlert(
                code: 'inactive_manager',
                severity: HealthStatus::Red,
                message: 'El gerente asignado está desactivado o no existe; requiere reasignación por la PMO.',
            );
        }

        $plannedEnd = Project::toCarbon($project->getAttribute('planned_end'));
        if ($plannedEnd !== null) {
            $today = $now->copy()->startOfDay();
            $plannedEndDay = $plannedEnd->copy()->startOfDay();

            if ($plannedEndDay->lessThan($today)) {
                $alerts[] = new HealthAlert(
                    code: 'overdue_schedule',
                    severity: HealthStatus::Red,
                    message: 'La fecha fin planificada venció el '.$plannedEndDay->format('d/m/Y').'.',
                );
            } elseif ($today->diffInDays($plannedEndDay) <= $this->scheduleWarningDays) {
                $remaining = (int) $today->diffInDays($plannedEndDay);
                $label = $remaining === 0 ? 'vence hoy' : "vence en {$remaining} día(s)";
                $alerts[] = new HealthAlert(
                    code: 'schedule_near_end',
                    severity: HealthStatus::Amber,
                    message: "La fecha fin planificada {$label} ({$plannedEndDay->format('d/m/Y')}).",
                );
            }
        }

        $pendingMandatoryCount = count($project->missingMandatory());
        if ($pendingMandatoryCount > 0) {
            $phaseName = $project->current_phase->label();

            if ($daysInPhase >= $this->phaseDaysCritical) {
                $alerts[] = new HealthAlert(
                    code: 'phase_days_critical',
                    severity: HealthStatus::Red,
                    message: "Lleva {$daysInPhase} días en {$phaseName} con {$pendingMandatoryCount} entregable(s) obligatorio(s) pendiente(s).",
                );
            } elseif ($daysInPhase >= $this->phaseDaysWarning) {
                $alerts[] = new HealthAlert(
                    code: 'phase_days_warning',
                    severity: HealthStatus::Amber,
                    message: "Lleva {$daysInPhase} días en {$phaseName} con {$pendingMandatoryCount} entregable(s) obligatorio(s) pendiente(s).",
                );
            }
        }

        if ($this->hasUnresolvedRejectionInCurrentPhase($project)) {
            $alerts[] = new HealthAlert(
                code: 'recent_rejection',
                severity: HealthStatus::Amber,
                message: 'La última solicitud de aprobación en la fase actual fue rechazada.',
            );
        }

        return $alerts;
    }

    private function resolvePhaseEntryDate(Project $project, Carbon $fallback): Carbon
    {
        $transitions = array_reverse($project->phase_transitions ?? []);
        $targetPhase = $project->current_phase->value;

        foreach ($transitions as $transition) {
            $type = (string) ($transition['type'] ?? '');
            $from = (string) ($transition['from_phase'] ?? '');
            $to = (string) ($transition['to_phase'] ?? '');

            if (
                in_array($type, [TransitionType::Advance->value, TransitionType::Retreat->value], true)
                && $to === $targetPhase
                && $from !== $to
            ) {
                $recorded = Project::toCarbon($transition['recorded_at'] ?? null);
                if ($recorded !== null) {
                    return $recorded;
                }
            }
        }

        if ($project->created_at !== null) {
            return $project->created_at->copy();
        }

        $plannedStart = Project::toCarbon($project->getAttribute('planned_start'));

        return $plannedStart !== null ? $plannedStart->copy() : $fallback->copy();
    }

    private function resolveReferenceDate(Project $project, Carbon $now): Carbon
    {
        if ($project->status === ProjectStatus::Closed) {
            return $this->findClosingTransitionDate($project)
                ?? $project->updated_at?->copy()
                ?? $now;
        }

        if ($project->status === ProjectStatus::Cancelled) {
            return $project->updated_at?->copy() ?? $now;
        }

        return $now;
    }

    private function findClosingTransitionDate(Project $project): ?Carbon
    {
        foreach (array_reverse($project->phase_transitions ?? []) as $transition) {
            if (
                ($transition['type'] ?? null) === TransitionType::Advance->value
                && ($transition['from_phase'] ?? null) === Phase::Closing->value
            ) {
                $closedAt = Project::toCarbon($transition['recorded_at'] ?? null);
                if ($closedAt !== null) {
                    return $closedAt;
                }
            }
        }

        return null;
    }

    private function hasUnresolvedRejectionInCurrentPhase(Project $project): bool
    {
        $current = $project->current_phase->value;

        foreach (array_reverse($project->phase_transitions ?? []) as $transition) {
            $type = (string) ($transition['type'] ?? '');
            $from = (string) ($transition['from_phase'] ?? '');
            $to = (string) ($transition['to_phase'] ?? '');

            if ($type === TransitionType::Rejection->value && $from === $current) {
                return true;
            }

            if (in_array($type, [TransitionType::Advance->value, TransitionType::Retreat->value], true) && ($to === $current || $from === $current)) {
                return false;
            }
        }

        return false;
    }

    /**
     * @param  list<HealthAlert>  $alerts
     */
    private function resolveOverallHealth(array $alerts): HealthStatus
    {
        foreach ($alerts as $alert) {
            if ($alert->severity === HealthStatus::Red) {
                return HealthStatus::Red;
            }
        }

        return $alerts !== [] ? HealthStatus::Amber : HealthStatus::Green;
    }
}
