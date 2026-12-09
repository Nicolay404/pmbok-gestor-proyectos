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

<nav aria-label="Secciones de la planificación"
     {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-1.5 rounded-tarjeta border border-borde bg-primario-suave/45 p-1.5']) }}>
    @foreach ($sections as $key => [$label, $icon, $routeName])
        @if(Route::has($routeName))
            @php($isActive = $key === $active)
            <a href="{{ route($routeName, $project) }}"
               @if($isActive) aria-current="page" @endif
               class="inline-flex min-h-10 items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs sm:text-sm no-underline transition duration-150 {{ $isActive ? 'bg-superficie font-semibold text-primario shadow-2xs ring-1 ring-primario/20' : 'font-medium text-texto-secundario hover:bg-superficie/70 hover:text-texto' }}">
                <x-icon :name="$icon" size="size-4" />
                <span>{{ $label }}</span>
            </a>
        @endif
    @endforeach
</nav>
