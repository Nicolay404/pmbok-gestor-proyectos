@props(['widget', 'scorecard'])

@php
    $chartId = 'chart-project-deliverables-'.$scorecard->project->getProjectId();
    $phaseTotal = $scorecard->mandatoryTotal + $scorecard->optionalTotal;
    $phaseCompleted = $scorecard->mandatoryCompleted + $scorecard->optionalCompleted;
    $phasePending = $scorecard->mandatoryPending + $scorecard->optionalPending;

    $chartConfig = [
        'type' => 'doughnut',
        'showLegend' => true,
        'data' => [
            'labels' => ['Completos en fase', 'Pendientes en fase'],
            'datasets' => [[
                'data' => [$phaseCompleted, $phasePending],
                'backgroundColor' => ['#166534', '#64748B'],
                'borderColor' => ['#FFFFFF', '#FFFFFF'],
                'borderWidth' => 2,
            ]],
        ],
    ];
    $summaryText = "En {$scorecard->currentPhase->label()}: {$phaseCompleted} completos y {$phasePending} pendientes de {$phaseTotal}.";
@endphp

<x-cmi.widget-card :widget="$widget" subtitle="Entregables de la fase actual frente al total del proyecto">
    <div class="grid gap-4 sm:grid-cols-2 sm:items-center">
        <figure class="mx-auto w-full max-w-xs">
            <div class="relative h-48 w-full">
                <canvas
                    data-cmi-chart="{{ $chartId }}"
                    aria-label="Gráfico de entregables en {{ $scorecard->currentPhase->label() }}"
                    aria-describedby="{{ $chartId }}-summary"
                >Avance de entregables. {{ $summaryText }}</canvas>
                <script id="{{ $chartId }}" type="application/json">@json($chartConfig)</script>
            </div>
            <figcaption id="{{ $chartId }}-summary" class="mt-2 text-center text-xs text-texto-secundario">
                {{ $summaryText }}
            </figcaption>
        </figure>

        <dl class="space-y-3 text-sm">
            <div class="flex items-center justify-between border-b border-borde pb-2">
                <dt class="text-texto-secundario">Fase actual (completos)</dt>
                <dd class="font-mono font-semibold text-salud-verde">{{ $phaseCompleted }}</dd>
            </div>
            <div class="flex items-center justify-between border-b border-borde pb-2">
                <dt class="text-texto-secundario">Fase actual (pendientes)</dt>
                <dd class="font-mono font-semibold text-texto">{{ $phasePending }}</dd>
            </div>
            <div class="flex items-center justify-between border-b border-borde pb-2">
                <dt class="text-texto-secundario">Total proyecto (completos)</dt>
                <dd class="font-mono font-semibold text-texto">{{ $scorecard->projectDeliverablesCompleted }}</dd>
            </div>
            <div class="flex items-center justify-between">
                <dt class="text-texto-secundario">Total proyecto (pendientes)</dt>
                <dd class="font-mono font-semibold text-texto-secundario">{{ $scorecard->projectDeliverablesPending }}</dd>
            </div>
        </dl>
    </div>
</x-cmi.widget-card>
