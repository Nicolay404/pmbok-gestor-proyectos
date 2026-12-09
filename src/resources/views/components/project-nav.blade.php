{{-- Secciones de la carpeta del proyecto: barra segmentada limpia y accesible (spec 004+). --}}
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

<nav aria-label="Secciones del proyecto"
     {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-1.5 rounded-tarjeta border border-borde bg-superficie p-1.5 shadow-2xs']) }}>
    @foreach ($sections as $key => $section)
        @php($isActive = $key === $active)
        <a href="{{ $section['url'] }}"
           @if($isActive) aria-current="page" @endif
           class="inline-flex min-h-10 items-center gap-2 rounded-xl px-3.5 py-2 text-xs sm:text-sm no-underline transition duration-150 {{ $isActive ? 'bg-primario font-semibold text-white shadow-xs' : 'font-medium text-texto-secundario hover:bg-fondo hover:text-texto' }}">
            <x-icon :name="$section['icon']" size="size-4" />
            <span>{{ $section['label'] }}</span>
        </a>
    @endforeach
</nav>

@if($project->status === \App\Enums\ProjectStatus::Closed)
    {{-- Spec 009, FR-016: el proyecto cerrado se puede consultar pero no modificar. --}}
    <p class="flex items-start gap-2 rounded-tarjeta border border-borde bg-fondo/60 p-3 text-sm text-texto">
        <x-icon name="lock" size="size-5" class="mt-0.5 shrink-0" />
        <span><strong>Proyecto archivado en modo de solo lectura.</strong> Se puede consultar todo su historial, pero ya no admite cambios.</span>
    </p>
@endif
