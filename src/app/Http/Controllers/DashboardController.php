<?php

namespace App\Http\Controllers;

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectStatusSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $summary = null;
        if ($user->isSuperadmin()) {
            $summary = [
                'active_users' => User::query()->active()->count(),
                'active_managers' => User::query()->managers()->active()->count(),
                'audit_entries' => AuditLog::query()->count(),
            ];
        }

        $projectsQuery = Project::query()->orderByDesc('updated_at');
        if (! $user->isSuperadmin()) {
            $projectsQuery->where('manager_id', (string) $user->getKey());
        }

        $projects = $projectsQuery->get();
        $totalProjects = $projects->count();
        $activeProjects = 0;
        $pendingMandatory = 0;
        $readyToAdvance = 0;

        $phaseCounts = [];
        foreach (Phase::ordered() as $phase) {
            $phaseCounts[$phase->value] = 0;
        }

        foreach ($projects as $project) {
            $phaseCounts[$project->current_phase->value] = ($phaseCounts[$project->current_phase->value] ?? 0) + 1;

            if ($project->status === ProjectStatus::Active) {
                $activeProjects++;
                $missingCount = count($project->missingMandatory($project->current_phase));
                $pendingMandatory += $missingCount;

                if ($missingCount === 0) {
                    $readyToAdvance++;
                }
            }
        }

        $phaseDistribution = [];
        foreach (Phase::ordered() as $phase) {
            $count = $phaseCounts[$phase->value] ?? 0;
            $phaseDistribution[] = [
                'phase' => $phase,
                'count' => $count,
                'percent' => $totalProjects > 0 ? (int) round(($count / $totalProjects) * 100) : 0,
            ];
        }

        $recentSlice = $projects->take(4);
        $managerIds = $recentSlice
            ->pluck('manager_id')
            ->filter()
            ->map(static fn (mixed $id): string => (string) $id)
            ->unique()
            ->values()
            ->all();

        $managers = $managerIds === []
            ? collect()
            : User::query()->whereIn('_id', $managerIds)->get()->keyBy(static fn (User $m): string => (string) $m->getKey());

        $recentProjects = [];
        foreach ($recentSlice as $project) {
            $mandatoryTotal = count($project->mandatoryFor($project->current_phase));
            $mandatoryDone = $mandatoryTotal - count($project->missingMandatory($project->current_phase));
            $progress = $mandatoryTotal > 0 ? (int) round(($mandatoryDone / $mandatoryTotal) * 100) : 100;
            $manager = $managers->get((string) $project->manager_id);

            $recentProjects[] = [
                'project' => $project,
                'manager_name' => $manager instanceof User ? $manager->name : 'Sin gerente asignado',
                'mandatory_done' => $mandatoryDone,
                'mandatory_total' => $mandatoryTotal,
                'progress' => $progress,
            ];
        }

        return view('dashboard', [
            'user' => $user,
            'summary' => $summary,
            'metrics' => [
                'total_projects' => $totalProjects,
                'active_projects' => $activeProjects,
                'pending_mandatory' => $pendingMandatory,
                'ready_to_advance' => $readyToAdvance,
            ],
            'phaseDistribution' => $phaseDistribution,
            'recentProjects' => $recentProjects,
            'statuses' => ProjectStatusSetting::catalog(),
        ]);
    }
}
