@props(['widget', 'scorecard'])

<x-cmi.widget-card :widget="$widget" subtitle="Fase {{ $scorecard->currentPhase->label() }}">
    <x-slot:headerAction>
        <a href="{{ route('projects.phase', [$scorecard->project, $scorecard->currentPhase->value]) }}"
           class="inline-flex min-h-9 items-center gap-1 rounded-full border border-borde px-3 text-xs font-semibold text-primario no-underline transition hover:bg-primario-suave">
            <span>Abrir fase</span>
            <x-icon name="chevron-right" size="size-3.5" />
        </a>
    </x-slot:headerAction>

    @if ($scorecard->pendingDeliverables === [])
        <div class="flex items-center gap-2 rounded-xl bg-salud-verde-fondo px-4 py-3 text-sm font-medium text-salud-verde">
            <x-icon name="check-circle" size="size-5" />
            <span>No hay entregables pendientes en la fase actual.</span>
        </div>
    @else
        <ul class="divide-y divide-borde">
            @foreach ($scorecard->pendingDeliverables as $item)
                @php
                    $isMandatory = ($item['mandatory'] ?? false) === true;
                    $domains = array_filter(array_map(
                        static fn (string $key): ?string => \App\Enums\PerformanceDomain::tryFrom($key)?->label(),
                        (array) ($item['domains'] ?? []),
                    ));
                @endphp
                <li class="flex flex-wrap items-start justify-between gap-2 py-2.5 first:pt-0 last:pb-0">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-texto">{{ $item['name'] ?? 'Entregable' }}</p>
                        @if ($domains !== [])
                            <p class="mt-0.5 text-xs text-texto-secundario">{{ implode(', ', $domains) }}</p>
                        @endif
                    </div>
                    <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $isMandatory ? 'bg-primario-suave text-primario' : 'bg-fondo text-texto-secundario' }}">
                        {{ $isMandatory ? 'Obligatorio' : 'Opcional' }}
                    </span>
                </li>
            @endforeach
        </ul>
    @endif
</x-cmi.widget-card>
