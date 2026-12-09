{{-- Subsecciones de la fase de Seguimiento, control y cambios (spec 008). --}}
@props(['project', 'active' => 'summary'])

@php
    $sections = [
        'summary' => ['Resumen', 'activity', 'monitoring.show'],
        'evm' => ['Valor ganado', 'bar-chart', 'evm.index'],
        'changes' => ['Solicitudes de cambio', 'sliders', 'changes.index'],
        'baselines' => ['Versiones de líneas base', 'lock', 'monitoring.baselines'],
        'risks' => ['Seguimiento de riesgos', 'alert-triangle', 'risk-tracking.index'],
        'lessons' => ['Lecciones aprendidas', 'file-text', 'lessons.index'],
    ];
@endphp

<nav aria-label="Secciones de seguimiento y control"
     {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-1.5 rounded-tarjeta border border-borde bg-primario-suave/45 p-1.5']) }}>
    @foreach ($sections as $key => [$label, $icon, $routeName])
        @if(Route::has($routeName))
            @php($isActive = $key === $active)
            <a href="{{ route($routeName, $project) }}"
               @if($isActive) aria-current="page" @endif
               class="inline-flex min-h-10 items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs sm:text-sm no-underline transition duration-150 {{ $isActive ? 'bg-superficie font-semibold text-primario shadow-2xs ring-1 ring-primario/20' : 'font-medium text-texto-secundario hover:bg-superficie/70 hover:text-texto' }}">
                <x-icon :name="$icon" size="size-4" />
                <span>{{ $label }}</span>
            </a>
        @endif
    @endforeach
</nav>
