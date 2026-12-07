@props(['widget', 'scorecard'])

<x-cmi.widget-card :widget="$widget">
    <div class="flex flex-col gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center rounded-full border px-3 py-1 text-sm font-semibold {{ $scorecard->currentPhase->surfaceClasses() }}">
                {{ $scorecard->currentPhase->label() }}
            </span>
            <x-status-badge :setting="$scorecard->statusSetting" />
        </div>

        <div>
            <div class="flex items-center justify-between text-xs text-texto-secundario">
                <span>Fase {{ $scorecard->currentPhase->order() }} de 5</span>
                <span class="font-mono font-semibold text-texto">{{ $scorecard->lifecycleProgressPercent }}%</span>
            </div>
            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-fondo" aria-hidden="true">
                <div class="anim-bar-grow h-full rounded-full bg-primario" style="width: {{ $scorecard->lifecycleProgressPercent }}%"></div>
            </div>
        </div>
    </div>
</x-cmi.widget-card>
