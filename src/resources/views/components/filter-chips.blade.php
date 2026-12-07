{{-- Grupo de filtros del portafolio como enlaces con contador (FR-018). Cada chip conserva los otros filtros. --}}
@props(['name', 'legend', 'options', 'filters', 'allLabel' => 'Todas'])

@php
    $selected = $filters[$name] ?? null;
    $others = array_diff_key($filters, [$name => true]);
    $chip = 'inline-flex min-h-10 items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-sm no-underline transition';
    $phaseDots = [
        'initiation' => 'bg-fase-inicio',
        'planning' => 'bg-fase-planificacion',
        'execution' => 'bg-fase-ejecucion',
        'monitoring_control' => 'bg-fase-seguimiento',
        'closing' => 'bg-fase-cierre',
    ];
@endphp

<nav aria-label="{{ $legend }}" class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3">
    <p class="shrink-0 text-xs font-semibold text-texto-secundario sm:w-36">{{ $legend }}</p>
    <ul class="flex flex-wrap gap-2">
        <li>
            <a href="{{ route('projects.index', $others) }}" @if($selected === null) aria-current="true" @endif
               class="{{ $chip }} {{ $selected === null ? 'border-primario bg-primario font-semibold text-white' : 'border-borde bg-superficie text-texto hover:bg-fondo' }}">
                {{ $allLabel }}
            </a>
        </li>
        @foreach ($options as $value => $option)
            @php($isSelected = $selected === $value)
            <li>
                <a href="{{ route('projects.index', array_merge($others, [$name => $value])) }}" @if($isSelected) aria-current="true" @endif
                   class="{{ $chip }} {{ $isSelected ? 'border-primario bg-primario font-semibold text-white' : 'border-borde bg-superficie text-texto hover:bg-fondo' }}">
                    @if($name === 'fase' && isset($phaseDots[$value]))
                        <span class="size-2 shrink-0 rounded-full {{ $isSelected ? 'bg-white' : $phaseDots[$value] }}" aria-hidden="true"></span>
                    @endif
                    <span>{{ $option['label'] }} ({{ $option['count'] }})</span>
                </a>
            </li>
        @endforeach
    </ul>
</nav>
