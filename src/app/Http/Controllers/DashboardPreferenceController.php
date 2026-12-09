<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSavedDashboardViewRequest;
use App\Http\Requests\UpdateDashboardPreferenceRequest;
use App\Models\User;
use App\Services\DashboardLayoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class DashboardPreferenceController extends Controller
{
    public function __construct(
        private readonly DashboardLayoutService $layoutService,
    ) {}

    public function update(UpdateDashboardPreferenceRequest $request, string $scope): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var list<array{id: string, visible: bool|int|string, span: int|string, order: int|string}> $widgets */
        $widgets = $request->validated('widgets');

        try {
            $this->layoutService->saveUserLayout($user, $scope, $widgets);
        } catch (InvalidArgumentException $e) {
            return $this->redirectBack($request, $scope)->withErrors(['widgets' => $e->getMessage()]);
        }

        return $this->redirectBack($request, $scope)->with('status', 'Personalización del cuadro de mando guardada.');
    }

    public function reset(Request $request, string $scope): RedirectResponse
    {
        Gate::authorize('cmi.personalize', $scope);

        /** @var User $user */
        $user = $request->user();
        $this->layoutService->resetUserLayout($user, $scope);

        return $this->redirectBack($request, $scope)->with('status', 'Diseño restablecido a los valores predeterminados de tu rol.');
    }

    public function storeView(StoreSavedDashboardViewRequest $request, string $scope): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var string $name */
        $name = $request->validated('name');
        /** @var array<string, mixed> $filters */
        $filters = (array) ($request->validated('filters') ?? []);
        /** @var list<array{id: string, visible: bool|int|string, span: int|string, order: int|string}> $widgets */
        $widgets = $request->validated('widgets');

        try {
            $this->layoutService->saveUserView($user, $scope, $name, $filters, $widgets);
        } catch (InvalidArgumentException $e) {
            return $this->redirectBack($request, $scope)->withErrors(['view_name' => $e->getMessage()]);
        }

        return $this->redirectBack($request, $scope)->with('status', "Vista personalizada '{$name}' guardada.");
    }

    public function destroyView(Request $request, string $scope, string $viewId): RedirectResponse
    {
        Gate::authorize('cmi.personalize', $scope);

        /** @var User $user */
        $user = $request->user();
        $this->layoutService->deleteUserView($user, $scope, $viewId);

        return $this->redirectBack($request, $scope)->with('status', 'Vista personalizada eliminada.');
    }

    private function redirectBack(Request $request, string $scope): RedirectResponse
    {
        $returnUrl = $request->input('return_url');
        if (is_string($returnUrl) && str_starts_with($returnUrl, url('/'))) {
            return redirect()->to($returnUrl);
        }

        $fallback = $scope === 'portfolio' ? route('scorecards.portfolio') : route('scorecards.index');

        return redirect()->back(fallback: $fallback);
    }
}
