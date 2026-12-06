{{-- Indicador del ciclo de vida: las 5 fases con su estado en texto e icono (FR-016). --}}
@props(['project'])

@php
    $states = [
        'completed' => ['texto' => 'Completada', 'icono' => '✔'],
        'current' => ['texto' => 'Actual', 'icono' => '●'],
        'locked' => ['texto' => 'Bloqueada', 'icono' => '🔒'],
    ];
@endphp

<ol aria-label="Ciclo de vida del proyecto" class="grid gap-2 sm:grid-cols-5">
    @foreach (\App\Enums\Phase::ordered() as $phase)
        @php
            $state = $project->phaseState($phase);
            $info = $states[$state];
        @endphp
        <li @if($state === 'current') aria-current="step" @endif
            class="flex items-center gap-2 rounded-tarjeta border px-3 py-2 text-sm {{ $state === 'locked' ? 'border-borde bg-superficie text-texto-secundario' : $phase->surfaceClasses() }} {{ $state === 'current' ? 'border-2 font-semibold' : '' }}">
            <span aria-hidden="true">{{ $info['icono'] }}</span>
            <span class="flex flex-col leading-tight">
                <span class="font-semibold">{{ $phase->label() }}</span>
                <span class="text-xs">{{ $info['texto'] }}</span>
            </span>
        </li>
    @endforeach
</ol>
