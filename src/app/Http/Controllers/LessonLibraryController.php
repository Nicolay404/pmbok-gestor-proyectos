<?php

namespace App\Http\Controllers;

use App\Enums\LessonCategory;
use App\Enums\PerformanceDomain;
use App\Models\Project;
use App\Services\LessonLibraryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Biblioteca transversal de lecciones de proyectos cerrados (spec 009, US5).
 */
class LessonLibraryController extends Controller
{
    public function __construct(
        private readonly LessonLibraryService $library,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Project::class);

        $domain = is_string($request->query('dominio')) ? $request->query('dominio') : null;
        $category = is_string($request->query('categoria')) ? $request->query('categoria') : null;
        $text = is_string($request->query('q')) ? $request->query('q') : null;

        return view('lessons.library', [
            'rows' => $this->library->search($domain, $category, $text),
            'hasAny' => $this->library->search()->isNotEmpty(),
            'domainFilter' => $domain,
            'categoryFilter' => $category,
            'text' => $text,
            'domains' => PerformanceDomain::cases(),
            'categories' => LessonCategory::cases(),
        ]);
    }
}
