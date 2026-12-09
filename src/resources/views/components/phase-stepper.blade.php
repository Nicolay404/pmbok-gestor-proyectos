{{-- Indicador del ciclo de vida: las 5 fases secuenciales con su estado en texto e icono (FR-016). --}}
@props(['project'])

@php
    $states = [
        'completed' => ['texto' => 'Completada', 'icono' => 'check-circle'],
        'current' => ['texto' => 'Actual', 'icono' => 'current'],
        'locked' => ['texto' => 'Bloqueada', 'icono' => 'lock'],
    ];
@endphp

<ol aria-label="Ciclo de vida del proyecto" class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-5">
    @foreach (\App\Enums\Phase::ordered() as $phase)
        @php
            $state = $project->phaseState($phase);
            $info = $states[$state];
        @endphp
        <li @if($state === 'current') aria-current="step" @endif
            class="flex items-center gap-2.5 rounded-tarjeta border px-3.5 py-3 text-sm transition {{ $state === 'locked' ? 'border-borde bg-fondo/65 text-texto-secundario' : $phase->surfaceClasses() }} {{ $state === 'current' ? 'border-2 shadow-xs ring-2 ring-primario/10' : '' }}">
            <span class="flex size-8 shrink-0 items-center justify-center rounded-full {{ $state === 'locked' ? 'bg-superficie text-texto-secundario' : 'bg-superficie/90' }}" aria-hidden="true">
                <x-icon :name="$info['icono']" size="size-4" />
            </span>
            <span class="min-w-0 flex-1 leading-snug">
                <span class="block text-xs font-bold text-texto">{{ $phase->label() }}</span>
                <span class="mt-0.5 block text-[11px] {{ $state === 'locked' ? 'text-texto-secundario' : 'font-semibold' }}">{{ $info['texto'] }}</span>
            </span>
            <span class="shrink-0 font-mono text-xs font-bold opacity-65" aria-hidden="true">{{ $phase->order() }}</span>
        </li>
    @endforeach
</ol>
