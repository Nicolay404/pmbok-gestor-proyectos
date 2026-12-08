{{-- Subsecciones de la fase de Ejecución del proyecto (spec 007). Cada enlace aparece solo si su ruta existe. --}}
@props(['project', 'active' => 'summary'])

@php
    $sections = [
        'summary' => ['Resumen', 'clipboard', 'execution.show'],
        'board' => ['Tablero', 'check-circle', 'tasks.index'],
        'worklogs' => ['Registros', 'clock', 'worklogs.index'],
        'incidents' => ['Incidentes', 'alert-triangle', 'incidents.index'],
        'deliveries' => ['Entregables', 'tag', 'deliveries.index'],
    ];
@endphp

<nav aria-label="Secciones de la ejecución" {{ $attributes->merge(['class' => 'flex flex-wrap gap-2']) }}>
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
