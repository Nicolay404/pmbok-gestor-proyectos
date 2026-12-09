@props(['widget', 'bsc'])

@php
    $perspectiveMap = [
        'bsc_financial' => \App\Enums\BscPerspective::Financial,
        'bsc_client_stakeholders' => \App\Enums\BscPerspective::ClientStakeholders,
        'bsc_internal_processes' => \App\Enums\BscPerspective::InternalProcesses,
        'bsc_learning_growth' => \App\Enums\BscPerspective::LearningGrowth,
    ];
    $perspective = $perspectiveMap[$widget->id] ?? \App\Enums\BscPerspective::Financial;
    $metrics = $bsc->metricsFor($perspective);
@endphp

<section aria-labelledby="widget-{{ $widget->id }}"
         class="{{ $widget->gridSpanClasses() }} rounded-tarjeta border border-borde bg-superficie p-5">
    <div class="flex flex-wrap items-start justify-between gap-2 border-b border-borde/80 pb-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-primario">
                Perspectiva {{ $perspective->label() }}
            </p>
            <h2 id="widget-{{ $widget->id }}" class="mt-0.5 text-base font-bold text-texto">
                {{ $widget->title }}
            </h2>
            <p class="mt-0.5 text-xs text-texto-secundario">
                PMBOK 7: {{ $perspective->pmbokDomains() }}
            </p>
        </div>
    </div>

    <div class="mt-4 space-y-3">
        @foreach ($metrics as $metric)
            @php
                $directionBadge = match ($metric->trendDirection()) {
                    'improving' => ['Mejora', 'text-salud-verde bg-salud-verde-fondo'],
                    'worsening' => ['Empeora', 'text-salud-rojo bg-salud-rojo-fondo'],
                    'stable' => ['Estable', 'text-texto-secundario bg-fondo'],
                    default => null,
                };
            @endphp
            <article class="rounded-xl border border-borde/80 bg-fondo/60 p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-texto">{{ $metric->name }}</h3>
                        <p class="mt-0.5 text-xs text-texto-secundario">{{ $metric->description }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        @if ($metric->status !== null)
                            <x-cmi.health-badge :health="$metric->status" />
                        @else
                            <span class="inline-flex items-center gap-1 rounded-full border border-borde bg-superficie px-2.5 py-1 text-xs font-semibold text-texto-secundario">
                                <x-icon name="circle" size="size-3.5" />
                                <span>Sin datos</span>
                            </span>
                        @endif
                    </div>
                </div>

                <div class="mt-3 flex flex-wrap items-baseline justify-between gap-3">
                    <div class="flex items-baseline gap-2">
                        <span class="font-mono text-2xl font-bold text-texto">
                            {{ $metric->formattedValue }}
                        </span>
                        @if ($directionBadge !== null)
                            <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $directionBadge[1] }}">
                                {{ $directionBadge[0] }}
                            </span>
                        @endif
                    </div>
                    <div class="text-right text-xs text-texto-secundario">
                        <p>Meta: <strong class="font-mono text-texto">{{ $metric->formattedTarget() }}</strong></p>
                        <p class="mt-0.5 font-mono text-[11px]">{{ $metric->formattedThresholds() }}</p>
                    </div>
                </div>

                @if ($metric->value === null && $metric->missingReason !== null)
                    <p class="mt-2 text-xs text-texto-secundario">{{ $metric->missingReason }}</p>
                @elseif (! empty($metric->auxiliary['detail']))
                    <p class="mt-2 text-xs text-texto-secundario">{{ $metric->auxiliary['detail'] }}</p>
                @elseif ($metric->code === 'cpi' && ! empty($metric->auxiliary['ev']))
                    <p class="mt-2 font-mono text-xs text-texto-secundario">
                        EV: {{ $metric->auxiliary['ev'] }} · AC: {{ $metric->auxiliary['ac'] }}
                    </p>
                @elseif ($metric->code === 'budget_deviation' && ! empty($metric->auxiliary['cv']))
                    <p class="mt-2 font-mono text-xs text-texto-secundario">
                        CV: {{ $metric->auxiliary['cv'] }} · EV: {{ $metric->auxiliary['ev'] }}
                    </p>
                @elseif ($metric->code === 'eac_vs_bac' && ! empty($metric->auxiliary['eac']))
                    <p class="mt-2 font-mono text-xs text-texto-secundario">
                        EAC: {{ $metric->auxiliary['eac'] }} · BAC: {{ $metric->auxiliary['bac'] }} · VAC: {{ $metric->auxiliary['vac'] }}
                    </p>
                @elseif ($metric->code === 'spi' && ! empty($metric->auxiliary['ev']))
                    <p class="mt-2 font-mono text-xs text-texto-secundario">
                        EV: {{ $metric->auxiliary['ev'] }} · PV: {{ $metric->auxiliary['pv'] }}
                    </p>
                @endif

                <dl class="mt-2 flex flex-wrap gap-x-4 gap-y-1 border-t border-borde/60 pt-2 text-[11px] text-texto-secundario">
                    <div>
                        <dt class="inline font-semibold">Fórmula:</dt>
                        <dd class="inline font-mono">{{ $metric->formula }}</dd>
                    </div>
                    <div>
                        <dt class="inline font-semibold">Fuente:</dt>
                        <dd class="inline">{{ $metric->source }}</dd>
                    </div>
                </dl>
            </article>
        @endforeach
    </div>
</section>
