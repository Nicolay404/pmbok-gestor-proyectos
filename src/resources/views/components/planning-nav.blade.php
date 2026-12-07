{{-- Subsecciones de la planificación del proyecto (spec 006). Cada enlace aparece solo si su ruta existe. --}}
@props(['project', 'active' => 'summary'])

@php
    $sections = [
        'summary' => ['Resumen', 'clipboard', 'planning.show'],
        'scope' => ['Alcance', 'folder', 'scope.index'],
        'schedule' => ['Cronograma', 'calendar', 'schedule.index'],
        'budget' => ['Presupuesto', 'tag', 'budget.index'],
        'baselines' => ['Líneas base', 'lock', 'baselines.index'],
        'team' => ['Equipo', 'users', 'team.index'],
        'raci' => ['RACI', 'check-circle', 'raci.index'],
        'risks' => ['Riesgos', 'alert-triangle', 'risks.index'],
        'communications' => ['Comunicaciones', 'mail', 'communications.index'],
        'quality' => ['Calidad', 'shield', 'quality.index'],
    ];
@endphp

<nav aria-label="Secciones de la planificación" {{ $attributes->merge(['class' => 'flex flex-wrap gap-2']) }}>
    @foreach ($sections as $key => [$label, $icon, $routeName])
        @if(Route::has($routeName))
            @php($isActive = $key === $active)
            <a href="{{ route($routeName, $project) }}"
               @if($isActive) aria-current="page" @endif
               class="inline-flex min-h-11 items-center gap-1.5 rounded-full border px-3.5 text-sm no-underline transition {{ $isActive ? 'border-primario bg-primario-suave font-semibold text-primario' : 'border-borde bg-superficie font-medium text-texto hover:bg-fondo' }}">
                <x-icon :name="$icon" size="size-4" />
                <span>{{ $label }}</span>
            </a>
        @endif
    @endforeach
</nav>
