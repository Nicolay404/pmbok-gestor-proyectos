@props(['widget', 'portfolio'])

<x-cmi.widget-card :widget="$widget" subtitle="Ordenados por severidad: primero críticos, luego en riesgo">
    @if ($portfolio->alertProjects === [])
        <div class="flex items-center gap-2.5 rounded-xl bg-salud-verde-fondo px-4 py-3 text-sm font-medium text-salud-verde">
            <x-icon name="check-circle" size="size-5" />
            <span>Sin alertas activas en el portafolio. Todos los proyectos están en curso o cerrados.</span>
        </div>
    @else
        <ul class="divide-y divide-borde">
            @foreach ($portfolio->alertProjects as $item)
                <li class="flex flex-wrap items-start justify-between gap-3 py-3 first:pt-0 last:pb-0">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-cmi.health-badge :health="$item->health" />
                            <a href="{{ route('projects.scorecard', $item->project) }}"
                               class="text-sm font-bold text-texto underline decoration-borde hover:text-primario">
                                {{ $item->project->name }}
                            </a>
                            <span class="rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $item->currentPhase->surfaceClasses() }}">
                                {{ $item->currentPhase->label() }}
                            </span>
                        </div>
                        <ul class="mt-1.5 space-y-1 text-xs text-texto-secundario">
                            @foreach ($item->alerts as $alert)
                                <li>{{ $alert->message }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <a href="{{ route('projects.scorecard', $item->project) }}"
                       class="inline-flex min-h-11 shrink-0 items-center gap-1 rounded-full border border-texto-secundario bg-superficie px-3.5 text-xs font-semibold text-texto no-underline transition hover:bg-fondo">
                        <span>Abrir CMI<span class="sr-only"> de {{ $item->project->name }}</span></span>
                        <x-icon name="chevron-right" size="size-3.5" />
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</x-cmi.widget-card>
