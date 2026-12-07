{{-- Historial del acta: decisiones del sponsor y reaperturas, del más reciente al más antiguo (FR-013). --}}
@php
    $styles = [
        'approved' => 'bg-salud-verde-fondo text-salud-verde border-salud-verde',
        'rejected' => 'bg-salud-rojo-fondo text-salud-rojo border-salud-rojo',
        'reopened' => 'bg-salud-ambar-fondo text-salud-ambar border-salud-ambar',
    ];
    $events = array_reverse($charter->history ?? []);
@endphp

<section aria-labelledby="historial-acta-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5">
    <h2 id="historial-acta-titulo" class="text-lg font-bold text-texto">Historial del acta</h2>

    @if($events === [])
        <p class="mt-2 text-sm text-texto-secundario">Todavía no hay decisiones del sponsor.</p>
    @else
        <ol class="mt-4 space-y-4 border-l-2 border-borde pl-5">
            @foreach ($events as $event)
                @php
                    $type = \App\Enums\CharterEventType::tryFrom($event['type'] ?? '');
                    $decidedOn = \App\Models\Project::toCarbon($event['decided_on'] ?? null);
                    $recordedAt = \App\Models\Project::toCarbon($event['recorded_at'] ?? null);
                    $recorder = $people[$event['recorded_by'] ?? ''] ?? null;
                @endphp
                <li class="relative rounded-tarjeta border border-borde bg-fondo/40 p-4">
                    <span class="absolute -left-[27px] top-5 size-3 rounded-full border-2 border-superficie bg-primario" aria-hidden="true"></span>
                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $styles[$event['type'] ?? ''] ?? 'border-borde bg-fondo text-texto' }}">
                        {{ $type?->label() ?? ($event['type'] ?? '') }}
                    </span>
                    @if(! empty($event['sponsor']))
                        <p class="mt-2 text-sm text-texto">
                            Decisión de <strong>{{ $event['sponsor']['name'] }}</strong> ({{ $event['sponsor']['role'] }})
                            @if($decidedOn) el <time class="font-mono text-xs" datetime="{{ $decidedOn->toDateString() }}">{{ $decidedOn->format('d/m/Y') }}</time>@endif
                        </p>
                    @endif
                    <p class="mt-1 text-sm text-texto-secundario">
                        @if(($event['type'] ?? '') === 'reopened')<span class="font-semibold">Motivo:</span>@endif
                        {{ $event['comment'] ?? '' }}
                    </p>
                    <p class="mt-2 text-xs text-texto-secundario">
                        Registrado por {{ $recorder?->name ?? 'usuario eliminado' }}
                        @if($recordedAt) el <time class="font-mono" datetime="{{ $recordedAt->toIso8601String() }}">{{ $recordedAt->format('d/m/Y H:i') }}</time>@endif
                    </p>
                    @if(! empty($event['attachment']))
                        <a href="{{ route('charter.attachment', [$project, $event['id']]) }}"
                           class="mt-2 inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-primario underline">
                            <x-icon name="paperclip" size="size-4" />
                            <span>Descargar adjunto ({{ $event['attachment']['original_name'] ?? 'archivo' }})</span>
                        </a>
                    @endif
                </li>
            @endforeach
        </ol>
    @endif
</section>
