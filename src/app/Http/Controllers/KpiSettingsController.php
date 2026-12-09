<?php

namespace App\Http\Controllers;

use App\Enums\BscPerspective;
use App\Http\Requests\ResetKpiSettingsRequest;
use App\Http\Requests\UpdateKpiSettingsRequest;
use App\Models\User;
use App\Services\KpiSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class KpiSettingsController extends Controller
{
    public function __construct(
        private readonly KpiSettingsService $kpiSettings,
    ) {}

    public function index(): View
    {
        Gate::authorize('cmi.configure-kpis');

        return view('scorecards.settings.kpis', [
            'perspectives' => BscPerspective::ordered(),
            'definitions' => $this->kpiSettings->definitions(),
            'settings' => $this->kpiSettings->all(),
            'operational' => $this->kpiSettings->operationalThresholds(),
        ]);
    }

    public function update(UpdateKpiSettingsRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var array{kpis: array<string, array{target: float|int|string, green_threshold: float|int|string, amber_threshold: float|int|string}>, operational: array{phase_days_warning: int|string, phase_days_critical: int|string, schedule_warning_days: int|string}} $validated */
        $validated = $request->validated();

        $this->kpiSettings->updateAll($validated['kpis'], $validated['operational'], $actor);

        return redirect()
            ->route('cmi-settings.index')
            ->with('status', 'Metas y umbrales del CMI actualizados. Los semáforos reflejan los nuevos criterios de inmediato.');
    }

    public function reset(ResetKpiSettingsRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var string|null $code */
        $code = $request->validated('code');

        $this->kpiSettings->resetDefaults($code, $actor);

        $message = $code !== null
            ? 'Indicador restablecido a sus valores predeterminados.'
            : 'Todos los indicadores y umbrales operativos fueron restablecidos a los valores predeterminados.';

        return redirect()
            ->route('cmi-settings.index')
            ->with('status', $message);
    }
}
