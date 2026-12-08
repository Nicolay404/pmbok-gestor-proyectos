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

<nav aria-label="Secciones de seguimiento y control" {{ $attributes->merge(['class' => 'flex flex-wrap gap-2']) }}>
    @foreach ($sections as $key => [$label, $icon, $routeName])
        @if(Route::has($routeName))
            @php($isActive = $key === $active)
            <a href="{{ route($routeName, $project) }}"
               @if($isActive) aria-current="page" @endif
               class="inline-flex min-h-11 items-center gap-1.5 rounded-full border px-3.5 text-sm no-underline transition {{ $isActive ? 'border-primario bg-primario-suave font-semibold text-primario' : 'border-borde bg-superficie text-texto hover:bg-fondo' }}">
                <x-icon :name="$icon" size="size-4" />
                <span>{{ $label }}</span>
            </a>
        @endif
    @endforeach
</nav>
