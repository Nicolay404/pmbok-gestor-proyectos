<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesClosing;
use App\Models\Project;
use App\Models\ProjectStatusSetting;
use App\Services\Closing\ClosingConditions;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Verificación de las condiciones de cierre y aprobación del cierre (spec 009, US1 y US4).
 */
class ClosingController extends Controller
{
    use AuthorizesClosing;

    public function __construct(
        private readonly ClosingConditions $conditions,
    ) {}

    public function index(Project $project): View
    {
        $this->authorizeClosingView($project);

        return view('projects.closing.index', [
            'project' => $project,
            'statuses' => ProjectStatusSetting::catalog(),
            'conditions' => $this->conditions->forProject($project),
            'canManage' => Gate::allows('closing.manage', $project),
        ]);
    }
}
