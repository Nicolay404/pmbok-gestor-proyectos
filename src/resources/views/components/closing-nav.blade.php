{{-- Subsecciones de la fase de Cierre (spec 009). --}}
@props(['project', 'active' => 'summary'])

@php
    $sections = [
        'summary' => ['Verificación de cierre', 'check-circle', 'closing.index'],
        'report' => ['Informe final', 'bar-chart', 'closing.report'],
        'lessons' => ['Lecciones aprendidas', 'file-text', 'closing.lessons'],
    ];
@endphp

<nav aria-label="Secciones del cierre"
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
