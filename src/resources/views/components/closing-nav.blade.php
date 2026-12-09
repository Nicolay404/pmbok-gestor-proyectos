{{-- Subsecciones de la fase de Cierre (spec 009). --}}
@props(['project', 'active' => 'summary'])

@php
    $sections = [
        'summary' => ['Verificación de cierre', 'check-circle', 'closing.index'],
        'report' => ['Informe final', 'bar-chart', 'closing.report'],
        'lessons' => ['Lecciones aprendidas', 'file-text', 'closing.lessons'],
    ];
@endphp

<nav aria-label="Secciones del cierre" {{ $attributes->merge(['class' => 'flex flex-wrap gap-2']) }}>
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
