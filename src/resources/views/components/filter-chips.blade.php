{{-- Grupo de filtros del portafolio como enlaces con contador (FR-018). Cada chip conserva los otros filtros. --}}
@props(['name', 'legend', 'options', 'filters', 'allLabel' => 'Todas'])

@php
    $selected = $filters[$name] ?? null;
    $others = array_diff_key($filters, [$name => true]);
    $chip = 'inline-flex min-h-11 items-center rounded-full border px-4 text-sm no-underline';
@endphp

<nav aria-label="{{ $legend }}">
    <p class="text-sm font-semibold text-texto">{{ $legend }}</p>
    <ul class="mt-2 flex flex-wrap gap-2">
        <li>
            <a href="{{ route('projects.index', $others) }}" @if($selected === null) aria-current="true" @endif
               class="{{ $chip }} {{ $selected === null ? 'border-primario bg-primario text-white font-semibold' : 'border-borde bg-superficie text-texto hover:bg-fondo' }}">
                {{ $allLabel }}
            </a>
        </li>
        @foreach ($options as $value => $option)
            <li>
                <a href="{{ route('projects.index', array_merge($others, [$name => $value])) }}" @if($selected === $value) aria-current="true" @endif
                   class="{{ $chip }} {{ $selected === $value ? 'border-primario bg-primario text-white font-semibold' : 'border-borde bg-superficie text-texto hover:bg-fondo' }}">
                    {{ $option['label'] }} ({{ $option['count'] }})
                </a>
            </li>
        @endforeach
    </ul>
</nav>
