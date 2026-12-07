<?php

namespace App\Http\Controllers;

use App\Exceptions\Planning\PlanningException;
use App\Http\Requests\StoreRiskCategoryRequest;
use App\Models\RiskCategory;
use App\Models\User;
use App\Services\RiskCategoryService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Catálogo de categorías de riesgo del Superadmin (historia 7, FR-020).
 */
class RiskCategoryController extends Controller
{
    public function __construct(
        private readonly RiskCategoryService $categories,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', RiskCategory::class);

        return view('settings.risk-categories.index', ['categories' => $this->categories->all()]);
    }

    public function store(StoreRiskCategoryRequest $request): RedirectResponse
    {
        return $this->attempt($request, function (User $actor) use ($request): string {
            $category = $this->categories->create((string) $request->input('name'), $actor);

            return "Categoría {$category->name} añadida.";
        });
    }

    public function update(StoreRiskCategoryRequest $request, RiskCategory $category): RedirectResponse
    {
        return $this->attempt($request, function (User $actor) use ($request, $category): string {
            $this->categories->rename($category, (string) $request->input('name'), $actor);

            return "Categoría renombrada a {$category->name}. Los riesgos existentes conservan el nombre con el que se registraron.";
        });
    }

    public function deactivate(Request $request, RiskCategory $category): RedirectResponse
    {
        Gate::authorize('update', $category);

        return $this->attempt($request, function (User $actor) use ($category): string {
            $this->categories->deactivate($category, $actor);

            return "{$category->name} ya no se ofrece en riesgos nuevos.";
        });
    }

    public function reactivate(Request $request, RiskCategory $category): RedirectResponse
    {
        Gate::authorize('update', $category);

        return $this->attempt($request, function (User $actor) use ($category): string {
            $this->categories->reactivate($category, $actor);

            return "{$category->name} vuelve a ofrecerse en riesgos nuevos.";
        });
    }

    /**
     * @param  Closure(User): string  $action
     */
    private function attempt(Request $request, Closure $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        try {
            $message = $action($actor);
        } catch (PlanningException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('risk-categories.index')->with('status', $message);
    }
}
