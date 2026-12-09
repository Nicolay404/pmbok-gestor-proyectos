{{-- Grupo de filtros del portafolio como enlaces con contador (FR-018). Cada chip conserva los otros filtros. --}}
@props(['name', 'legend', 'options', 'filters', 'allLabel' => 'Todas'])

@php
    $selected = $filters[$name] ?? null;
    $others = array_diff_key($filters, [$name => true]);
    $chipBase = 'inline-flex min-h-11 items-center gap-2 rounded-full border px-3 py-1 text-sm font-medium no-underline transition duration-150 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-primario';

    $phaseDots = [
        'initiation' => 'bg-fase-inicio',
        'planning' => 'bg-fase-planificacion',
        'execution' => 'bg-fase-ejecucion',
        'monitoring_control' => 'bg-fase-seguimiento',
        'closing' => 'bg-fase-cierre',
    ];

    $phaseActive = [
        'initiation' => 'bg-fase-inicio-fondo text-fase-inicio border-fase-inicio font-semibold shadow-2xs',
        'planning' => 'bg-fase-planificacion-fondo text-fase-planificacion border-fase-planificacion font-semibold shadow-2xs',
        'execution' => 'bg-fase-ejecucion-fondo text-fase-ejecucion border-fase-ejecucion font-semibold shadow-2xs',
        'monitoring_control' => 'bg-fase-seguimiento-fondo text-fase-seguimiento border-fase-seguimiento font-semibold shadow-2xs',
        'closing' => 'bg-fase-cierre-fondo text-fase-cierre border-fase-cierre font-semibold shadow-2xs',
    ];

    $statusIcons = [
        'active' => 'play',
        'paused' => 'pause',
        'closed' => 'check-circle',
        'cancelled' => 'x-circle',
    ];

    $statusDots = [
        'active' => 'bg-primario',
        'paused' => 'bg-texto-secundario',
        'closed' => 'bg-estado-oscuro',
        'cancelled' => 'bg-salud-rojo',
    ];
@endphp

<nav aria-label="{{ $legend }}" class="flex flex-col gap-2 sm:flex-row sm:items-start sm:gap-3">
    <p class="shrink-0 pt-1.5 text-sm font-semibold text-texto-secundario sm:w-36">{{ $legend }}</p>
    <ul class="flex flex-wrap items-center gap-1.5">
        <li>
            <a href="{{ route('projects.index', $others) }}" @if($selected === null) aria-current="true" @endif
               class="{{ $chipBase }} {{ $selected === null ? 'border-primario bg-primario font-semibold text-white shadow-2xs' : 'border-borde bg-superficie text-texto hover:border-primario/40 hover:bg-fondo' }}">
                <span>{{ $allLabel }}</span>
            </a>
        </li>

        @foreach ($options as $value => $option)
            @php
                $isSelected = $selected === $value;

                if ($name === 'fase' && $isSelected && isset($phaseActive[$value])) {
                    $stateClasses = $phaseActive[$value];
                } elseif ($isSelected) {
                    $stateClasses = 'border-primario bg-primario font-semibold text-white shadow-2xs';
                } else {
                    $stateClasses = 'border-borde bg-superficie text-texto hover:border-primario/40 hover:bg-fondo';
                }

                $initials = '';
                if ($name === 'gerente') {
                    $initials = collect(preg_split('/\s+/', trim((string) $option['label'])) ?: [])
                        ->filter()
                        ->take(2)
                        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                        ->join('');
                }
            @endphp
            <li>
                <a href="{{ route('projects.index', array_merge($others, [$name => $value])) }}"
                   aria-label="{{ $option['label'] }} ({{ $option['count'] }})"
                   @if($isSelected) aria-current="true" @endif
                   class="{{ $chipBase }} {{ $stateClasses }}">
                    @if($name === 'fase' && isset($phaseDots[$value]))
                        <span class="size-2 shrink-0 rounded-full {{ $phaseDots[$value] }}" aria-hidden="true"></span>
                    @elseif($name === 'gerente')
                        <span class="flex size-6 shrink-0 items-center justify-center rounded-full text-[0.8125rem] font-bold tracking-tight {{ $isSelected ? 'bg-white text-primario' : 'bg-primario-suave text-primario' }}" aria-hidden="true">
                            {{ $initials }}
                        </span>
                    @elseif($name === 'estado' && isset($statusIcons[$value]))
                        <span class="size-1.5 shrink-0 rounded-full {{ $isSelected ? 'bg-white' : ($statusDots[$value] ?? 'bg-texto-secundario') }}" aria-hidden="true"></span>
                        <x-icon :name="$statusIcons[$value]" size="size-3.5" class="shrink-0" />
                    @endif

                    <span>{{ $option['label'] }}</span>
                    <span aria-hidden="true"
                          class="inline-flex min-w-5 items-center justify-center rounded-full px-1.5 py-0.5 font-mono text-sm font-semibold leading-none {{ $isSelected ? ($name === 'fase' ? 'bg-white/85 text-texto' : 'bg-white/20 text-white') : 'bg-fondo text-texto-secundario' }}">
                        {{ $option['count'] }}
                    </span>
                </a>
            </li>
        @endforeach
    </ul>
</nav>
