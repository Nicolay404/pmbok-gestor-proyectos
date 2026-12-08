{{-- Secciones de la carpeta del proyecto: fases, registro de interesados y acta (spec 004). --}}
@props(['project', 'active' => 'phases'])

@php
    $sections = [
        'phases' => ['label' => 'Fases', 'icon' => 'folder', 'url' => route('projects.phase', [$project, $project->current_phase->value])],
        'stakeholders' => ['label' => 'Interesados', 'icon' => 'users', 'url' => route('stakeholders.index', $project)],
        'charter' => ['label' => 'Acta de constitución', 'icon' => 'file-text', 'url' => route('charter.show', $project)],
        'planning' => ['label' => 'Planificación', 'icon' => 'clipboard', 'url' => route('planning.show', $project)],
        'execution' => ['label' => 'Ejecución', 'icon' => 'play', 'url' => route('execution.show', $project)],
        'monitoring' => ['label' => 'Seguimiento', 'icon' => 'activity', 'url' => route('monitoring.show', $project)],
        'closing' => ['label' => 'Cierre', 'icon' => 'check-circle', 'url' => route('closing.index', $project)],
        'scorecard' => ['label' => 'Cuadro de mando', 'icon' => 'bar-chart', 'url' => route('projects.scorecard', $project)],
    ];
    if ($project->current_phase !== \App\Enums\Phase::Closing) {
        unset($sections['closing']);
    }
@endphp

<nav aria-label="Secciones del proyecto" {{ $attributes->merge(['class' => 'flex flex-wrap gap-2']) }}>
    @foreach ($sections as $key => $section)
        @php($isActive = $key === $active)
        <a href="{{ $section['url'] }}"
           @if($isActive) aria-current="page" @endif
           class="inline-flex min-h-11 items-center gap-2 rounded-full border px-4 text-sm no-underline transition {{ $isActive ? 'border-primario bg-primario-suave font-semibold text-primario' : 'border-borde bg-superficie font-medium text-texto hover:bg-fondo' }}">
            <x-icon :name="$section['icon']" size="size-4" />
            <span>{{ $section['label'] }}</span>
        </a>
    @endforeach
</nav>
