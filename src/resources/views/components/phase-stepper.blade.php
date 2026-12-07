{{-- Indicador del ciclo de vida: las 5 fases con su estado en texto e icono (FR-016). --}}
@props(['project'])

@php
    $states = [
        'completed' => ['texto' => 'Completada', 'icono' => 'check-circle'],
        'current' => ['texto' => 'Actual', 'icono' => 'current'],
        'locked' => ['texto' => 'Bloqueada', 'icono' => 'lock'],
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
            <x-icon :name="$info['icono']" size="size-5" />
            <span class="flex flex-col leading-tight">
                <span class="font-semibold">{{ $phase->label() }}</span>
                <span class="text-xs">{{ $info['texto'] }}</span>
            </span>
        </li>
    @endforeach
</ol>
