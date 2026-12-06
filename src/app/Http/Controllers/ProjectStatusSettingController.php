<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Enums\StatusColor;
use App\Http\Requests\UpdateProjectStatusSettingRequest;
use App\Models\ProjectStatusSetting;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Catálogo de los 4 estados de proyecto: solo se edita su presentación, nunca su comportamiento (FR-019a).
 */
class ProjectStatusSettingController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', ProjectStatusSetting::class);

        return view('settings.statuses.index', [
            'statuses' => ProjectStatusSetting::catalog(),
            'colors' => StatusColor::cases(),
        ]);
    }

    public function update(UpdateProjectStatusSettingRequest $request, string $status): RedirectResponse
    {
        $target = ProjectStatus::tryFrom($status);
        abort_if($target === null, 404);

        $setting = ProjectStatusSetting::query()->where('key', $target->value)->first() ?? ProjectStatusSetting::defaultFor($target);
        Gate::authorize('update', $setting);

        /** @var User $actor */
        $actor = $request->user();
        $before = $this->auditView($setting);

        $setting->fill([
            'label' => (string) $request->input('label'),
            'description' => $request->filled('description') ? (string) $request->input('description') : null,
            'color_token' => (string) $request->input('color_token'),
        ])->save();

        $this->audit->record('project_status.updated', 'project_status', $target->value, $before, $this->auditView($setting), $actor);

        return redirect()->route('statuses.index')
            ->with('status', "Estado {$setting->label} actualizado en todos los proyectos.");
    }

    /**
     * @return array<string, string|null>
     */
    private function auditView(ProjectStatusSetting $setting): array
    {
        return [
            'label' => $setting->label,
            'description' => $setting->description,
            'color_token' => $setting->color_token,
        ];
    }
}
