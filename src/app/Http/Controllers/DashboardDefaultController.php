<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\UpdateDashboardDefaultRequest;
use App\Models\User;
use App\Services\CmiWidgetCatalog;
use App\Services\DashboardLayoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

class DashboardDefaultController extends Controller
{
    public function __construct(
        private readonly DashboardLayoutService $layoutService,
        private readonly CmiWidgetCatalog $catalog,
    ) {}

    public function index(): View
    {
        Gate::authorize('cmi.configure-defaults');

        $configurations = [
            [
                'scope' => 'project',
                'role' => UserRole::Manager,
                'title' => 'CMI de proyecto · Rol Administrador (Gerente)',
                'catalog' => $this->catalog->forProject(),
                'default' => $this->layoutService->defaultFor('project', UserRole::Manager),
            ],
            [
                'scope' => 'project',
                'role' => UserRole::Superadmin,
                'title' => 'CMI de proyecto · Rol Superadmin (PMO)',
                'catalog' => $this->catalog->forProject(),
                'default' => $this->layoutService->defaultFor('project', UserRole::Superadmin),
            ],
            [
                'scope' => 'portfolio',
                'role' => UserRole::Superadmin,
                'title' => 'CMI de portafolio · Rol Superadmin (PMO)',
                'catalog' => $this->catalog->forPortfolio(),
                'default' => $this->layoutService->defaultFor('portfolio', UserRole::Superadmin),
            ],
        ];

        return view('scorecards.settings.defaults', [
            'configurations' => $configurations,
        ]);
    }

    public function update(UpdateDashboardDefaultRequest $request, string $scope, string $role): RedirectResponse
    {
        $resolvedRole = UserRole::tryFrom($role);
        if ($resolvedRole === null) {
            abort(404);
        }

        /** @var User $actor */
        $actor = $request->user();
        /** @var list<array{id: string, visible: bool|int|string, span: int|string, order: int|string}> $widgets */
        $widgets = $request->validated('widgets');
        /** @var list<string> $mandatoryIds */
        $mandatoryIds = (array) ($request->validated('mandatory_widget_ids') ?? []);

        try {
            $this->layoutService->saveRoleDefault($scope, $resolvedRole, $widgets, $mandatoryIds, $actor);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('cmi-defaults.index')->withErrors(['defaults' => $e->getMessage()]);
        }

        return redirect()
            ->route('cmi-defaults.index')
            ->with('status', 'Diseño predeterminado e indicadores obligatorios actualizados correctamente.');
    }
}
