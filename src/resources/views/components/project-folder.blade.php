{{-- Tarjeta carpeta de proyecto (guía de diseño §3 y §4, ref-01 y ref-02). El color pastel identifica la fase actual. --}}
@props(['project', 'manager', 'statusSetting', 'index' => 0])

@php
    $phase = $project->current_phase;
    $isClosed = $project->status === \App\Enums\ProjectStatus::Closed;
    $mandatory = $project->mandatoryFor($phase);
    $mandatoryTotal = count($mandatory);
    $mandatoryDone = $mandatoryTotal - count($project->missingMandatory($phase));
    $progress = $mandatoryTotal > 0 ? (int) round(($mandatoryDone / $mandatoryTotal) * 100) : 100;

    $managerName = $manager?->name ?? 'Gerente eliminado';
    $managerInitials = collect(preg_split('/\s+/', trim($managerName)) ?: [])
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->join('');

    $surface = match (true) {
        $isClosed => 'bg-fase-cierre-fondo text-fase-cierre',
        $phase === \App\Enums\Phase::Initiation => 'bg-fase-inicio-fondo text-fase-inicio',
        $phase === \App\Enums\Phase::Planning => 'bg-fase-planificacion-fondo text-fase-planificacion',
        $phase === \App\Enums\Phase::Execution => 'bg-fase-ejecucion-fondo text-fase-ejecucion',
        $phase === \App\Enums\Phase::MonitoringControl => 'bg-fase-seguimiento-fondo text-fase-seguimiento',
        default => 'bg-fase-cierre-fondo text-fase-cierre',
    };
    $barColor = match (true) {
        $isClosed => 'bg-fase-cierre',
        $phase === \App\Enums\Phase::Initiation => 'bg-fase-inicio',
        $phase === \App\Enums\Phase::Planning => 'bg-fase-planificacion',
        $phase === \App\Enums\Phase::Execution => 'bg-fase-ejecucion',
        $phase === \App\Enums\Phase::MonitoringControl => 'bg-fase-seguimiento',
        default => 'bg-fase-cierre',
    };
@endphp

<article class="project-folder-wrap anim-stagger group flex flex-col" style="--stagger: {{ $index }};">
    {{-- Pestaña física de la carpeta fusionada sin corte con el cuerpo --}}
    <div class="project-folder-tab {{ $surface }}">
        @if($isClosed)
            <x-icon name="lock" size="size-3.5" />
        @endif
        <span>{{ $phase->label() }}</span>
    </div>

    {{-- Cuerpo de la carpeta --}}
    <div class="project-folder flex-1 p-4 {{ $surface }}">
        <div class="flex items-start justify-between gap-2">
            <x-status-badge :setting="$statusSetting" />
            <span class="font-mono text-xs font-semibold">
                {{ $mandatoryDone }}/{{ $mandatoryTotal }}
            </span>
        </div>

        <h3 class="mt-3 text-base font-bold leading-snug text-texto">
            <a href="{{ route('projects.show', $project) }}"
               class="no-underline after:absolute after:inset-0 after:rounded-tarjeta focus-visible:outline-none">
                {{ $project->name }}
            </a>
        </h3>

        <div class="mt-3">
            <div class="flex items-center justify-between text-xs text-texto-secundario">
                <span>Obligatorios de fase</span>
                <span class="font-mono font-medium">{{ $progress }}%</span>
            </div>
            <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-superficie/80" aria-hidden="true">
                <div class="anim-bar-grow h-full rounded-full {{ $barColor }}" style="width: {{ $progress }}%"></div>
            </div>
        </div>

        <div class="mt-4 flex items-center justify-between gap-2 border-t border-current/15 pt-3 text-xs text-texto">
            <div class="flex min-w-0 items-center gap-2">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-superficie text-[11px] font-bold text-texto shadow-2xs" aria-hidden="true">
                    {{ $managerInitials }}
                </span>
                <span class="truncate font-medium">
                    {{ $managerName }}
                    @if($manager && ! $manager->isActive())
                        <span class="text-texto-secundario">(desactivado)</span>
                    @endif
                </span>
            </div>
            @if($project->updated_at)
                <time class="shrink-0 font-mono text-[11px] text-texto-secundario"
                      datetime="{{ $project->updated_at->toIso8601String() }}">
                    {{ $project->updated_at->format('d/m') }}
                </time>
            @endif
        </div>
    </div>
</article>
