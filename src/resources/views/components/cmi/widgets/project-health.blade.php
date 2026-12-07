@props(['widget', 'scorecard'])

<x-cmi.widget-card :widget="$widget">
    <div class="flex flex-col gap-3">
        <div>
            <x-cmi.health-badge :health="$scorecard->health" size="lg" />
        </div>

        @if ($scorecard->alerts === [])
            <p class="text-sm text-texto-secundario">
                Sin alertas activas según los umbrales predeterminados.
            </p>
        @else
            <ul class="space-y-1.5 text-xs text-texto" aria-label="Alertas activas del proyecto">
                @foreach ($scorecard->alerts as $alert)
                    <li class="flex items-start gap-1.5">
                        <x-icon :name="$alert->severity->icon()"
                                size="size-3.5"
                                class="mt-0.5 {{ $alert->severity === \App\Enums\HealthStatus::Red ? 'text-salud-rojo' : 'text-salud-ambar' }}" />
                        <span>{{ $alert->message }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-cmi.widget-card>
