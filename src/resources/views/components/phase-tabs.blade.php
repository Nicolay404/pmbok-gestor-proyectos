{{-- Pestañas de la carpeta del proyecto: una por fase (guía de diseño §3). --}}
@props(['project', 'selected'])

<nav aria-label="Fases del proyecto" class="-mb-px flex flex-wrap gap-1 overflow-x-auto">
    @foreach (\App\Enums\Phase::ordered() as $phase)
        @php
            $isSelected = $phase === $selected;
            $locked = $project->phaseState($phase) === 'locked';
        @endphp
        <a href="{{ route('projects.phase', [$project, $phase->value]) }}"
           @if($isSelected) aria-current="page" @endif
           class="inline-flex min-h-11 items-center gap-1.5 rounded-t-tarjeta border border-b-0 px-4 py-2 text-sm font-medium no-underline {{ $isSelected ? $phase->surfaceClasses().' font-semibold' : 'border-borde bg-fondo text-texto-secundario hover:text-texto' }}">
            @if($locked)
                <x-icon name="lock" size="size-3.5" />
            @endif
            <span>{{ $phase->label() }}</span>
        </a>
    @endforeach
</nav>
