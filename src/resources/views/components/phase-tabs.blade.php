{{-- Pestañas de la carpeta del proyecto: una por fase en fila única desplazable (guía de diseño §3). --}}
@props(['project', 'selected'])

<nav aria-label="Fases del proyecto" class="phase-tablist -mb-px">
    @foreach (\App\Enums\Phase::ordered() as $phase)
        @php
            $isSelected = $phase === $selected;
            $state = $project->phaseState($phase);
            $mandatoryTotal = count($project->mandatoryFor($phase));
            $mandatoryDone = $mandatoryTotal - count($project->missingMandatory($phase));
        @endphp
        <a href="{{ route('projects.phase', [$project, $phase->value]) }}"
           @if($isSelected) aria-current="page" @endif
           class="relative inline-flex min-h-11 items-center gap-2 rounded-t-2xl border border-b-0 px-4 py-2.5 text-sm no-underline transition {{ $isSelected ? $phase->surfaceClasses().' border-t-[3px] font-semibold' : 'border-borde bg-superficie text-texto-secundario hover:bg-fondo hover:text-texto' }}">
            @if($state === 'locked')
                <x-icon name="lock" size="size-3.5" />
            @elseif($state === 'completed')
                <x-icon name="check-circle" size="size-3.5" />
            @else
                <x-icon name="current" size="size-3.5" />
            @endif
            <span>{{ $phase->label() }}</span>
            @if($mandatoryTotal > 0)
                <span class="rounded-full px-1.5 py-0.5 font-mono text-[11px] {{ $isSelected ? 'bg-superficie/80 text-texto' : 'bg-fondo text-texto-secundario' }}">
                    {{ $mandatoryDone }}/{{ $mandatoryTotal }}
                </span>
            @endif
        </a>
    @endforeach
</nav>
