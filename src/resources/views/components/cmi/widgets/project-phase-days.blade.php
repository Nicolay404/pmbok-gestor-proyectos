@props(['widget', 'scorecard', 'thresholds'])

<x-cmi.widget-card :widget="$widget">
    <div class="flex flex-col gap-2">
        <p class="font-mono text-3xl font-bold text-texto">
            {{ $scorecard->daysInCurrentPhase }}
            <span class="font-sans text-sm font-normal text-texto-secundario">
                {{ $scorecard->daysInCurrentPhase === 1 ? 'día' : 'días' }}
            </span>
        </p>

        <p class="text-xs text-texto-secundario">
            Desde el
            <time class="font-mono font-medium text-texto" datetime="{{ $scorecard->enteredCurrentPhaseAt->toDateString() }}">
                {{ $scorecard->enteredCurrentPhaseAt->format('d/m/Y') }}
            </time>
        </p>

        <p class="text-xs text-texto-secundario">
            Umbrales con pendientes:
            <span class="font-mono">{{ $thresholds['warning'] }}</span> d riesgo,
            <span class="font-mono">{{ $thresholds['critical'] }}</span> d crítico.
        </p>
    </div>
</x-cmi.widget-card>
