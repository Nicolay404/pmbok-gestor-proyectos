<?php

namespace App\Http\Controllers;

use App\Http\Requests\AuditLogFilterRequest;
use App\Models\AuditLog;
use App\Services\AuditQueryService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function __construct(
        private readonly AuditQueryService $queryService,
    ) {}

    public function index(AuditLogFilterRequest $request): View
    {
        /** @var array{actor_id?: string|null, action?: string|null, subject_type?: string|null, date_from?: string|null, date_to?: string|null} $filters */
        $filters = $request->validated();

        return view('audit-logs.index', [
            'entries' => $this->queryService->search($filters),
            'filters' => $filters,
            'options' => $this->queryService->filterOptions(),
        ]);
    }

    public function show(AuditLog $auditLog): View
    {
        Gate::authorize('view', $auditLog);

        return view('audit-logs.show', [
            'entry' => $auditLog,
        ]);
    }
}
