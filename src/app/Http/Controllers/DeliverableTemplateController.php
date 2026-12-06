<?php

namespace App\Http\Controllers;

use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use App\Http\Requests\StoreDeliverableTemplateRequest;
use App\Http\Requests\UpdateDeliverableTemplateRequest;
use App\Models\DeliverableTemplate;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Plantilla de entregables por fase (historia 5). Los cambios solo afectan a los proyectos nuevos (clarificación 2).
 */
class DeliverableTemplateController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', DeliverableTemplate::class);

        $templates = DeliverableTemplate::query()->orderBy('order')->get()
            ->groupBy(fn (DeliverableTemplate $template): string => $template->phase->value);

        return view('settings.templates.index', [
            'phases' => Phase::ordered(),
            'templates' => $templates,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', DeliverableTemplate::class);

        return view('settings.templates.create', ['domains' => PerformanceDomain::cases()]);
    }

    public function store(StoreDeliverableTemplateRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->templateData();

        $order = (int) DeliverableTemplate::query()->where('phase', $data['phase'])->max('order');

        $template = DeliverableTemplate::query()->create(array_merge($data, [
            'key' => (string) $request->input('key'),
            'active' => true,
            'order' => $order + 1,
        ]));

        $this->audit->record('deliverable_template.created', 'deliverable_template', (string) $template->getKey(), null, $this->auditView($template), $actor);

        return redirect()->route('templates.index')
            ->with('status', "Entregable tipo {$template->name} añadido. Se aplicará a los proyectos que se creen desde ahora.");
    }

    public function edit(DeliverableTemplate $template): View
    {
        Gate::authorize('update', $template);

        return view('settings.templates.edit', [
            'template' => $template,
            'domains' => PerformanceDomain::cases(),
        ]);
    }

    public function update(UpdateDeliverableTemplateRequest $request, DeliverableTemplate $template): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $before = $this->auditView($template);
        $active = $request->boolean('active');

        $template->fill(array_merge($request->templateData(), ['active' => $active]))->save();

        $action = $before['active'] === true && ! $active ? 'deliverable_template.deactivated' : 'deliverable_template.updated';
        $this->audit->record($action, 'deliverable_template', (string) $template->getKey(), $before, $this->auditView($template), $actor);

        return redirect()->route('templates.index')
            ->with('status', "Cambios guardados en {$template->name}. Los proyectos ya creados conservan su copia.");
    }

    /**
     * @return array<string, mixed>
     */
    private function auditView(DeliverableTemplate $template): array
    {
        return [
            'key' => $template->key,
            'phase' => $template->phase->value,
            'name' => $template->name,
            'description' => $template->description,
            'domains' => $template->domains,
            'mandatory' => $template->mandatory,
            'active' => $template->active,
        ];
    }
}
