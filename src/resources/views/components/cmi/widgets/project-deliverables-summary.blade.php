@props(['widget', 'scorecard'])

<x-cmi.widget-card :widget="$widget">
    <div class="flex flex-col gap-3">
        <div class="flex items-baseline justify-between gap-2">
            <p class="font-mono text-3xl font-bold text-texto">
                {{ $scorecard->mandatoryCompleted }}/{{ $scorecard->mandatoryTotal }}
            </p>
            <span class="font-mono text-sm font-semibold text-primario">
                {{ number_format($scorecard->mandatoryCompletionPercent, 0) }}%
            </span>
        </div>

        <p class="text-xs text-texto-secundario">
            Obligatorios completos en {{ $scorecard->currentPhase->label() }}
            @if ($scorecard->optionalTotal > 0)
                (opcionales: <span class="font-mono">{{ $scorecard->optionalCompleted }}/{{ $scorecard->optionalTotal }}</span>)
            @endif
        </p>

        @if ($scorecard->canAdvance)
            <p class="inline-flex items-center gap-1.5 rounded-full bg-salud-verde-fondo px-3 py-1 text-xs font-semibold text-salud-verde">
                <x-icon name="check-circle" size="size-3.5" />
                <span>Listo para solicitar paso de fase</span>
            </p>
        @elseif ($scorecard->project->status->allowsWork())
            <p class="text-xs font-medium text-texto-secundario">
                Faltan <span class="font-mono font-semibold text-texto">{{ $scorecard->mandatoryPending }}</span> entregable(s) obligatorio(s) para avanzar.
            </p>
        @endif
    </div>
</x-cmi.widget-card>
