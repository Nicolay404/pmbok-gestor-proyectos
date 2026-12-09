{{-- Tarjeta carpeta de proyecto por capas (guía de diseño §3 y §4, ref-01 y ref-02). El color pastel identifica la fase actual. --}}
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

    $theme = match (true) {
        $isClosed => [
            'surface' => 'bg-fase-cierre-fondo text-fase-cierre',
            'tabBg' => '#e2e4ea',
            'bar' => 'bg-fase-cierre',
        ],
        $phase === \App\Enums\Phase::Initiation => [
            'surface' => 'bg-fase-inicio-fondo text-fase-inicio',
            'tabBg' => '#e2d9fd',
            'bar' => 'bg-fase-inicio',
        ],
        $phase === \App\Enums\Phase::Planning => [
            'surface' => 'bg-fase-planificacion-fondo text-fase-planificacion',
            'tabBg' => '#d2e3fc',
            'bar' => 'bg-fase-planificacion',
        ],
        $phase === \App\Enums\Phase::Execution => [
            'surface' => 'bg-fase-ejecucion-fondo text-fase-ejecucion',
            'tabBg' => '#fbdcc7',
            'bar' => 'bg-fase-ejecucion',
        ],
        $phase === \App\Enums\Phase::MonitoringControl => [
            'surface' => 'bg-fase-seguimiento-fondo text-fase-seguimiento',
            'tabBg' => '#cdeede',
            'bar' => 'bg-fase-seguimiento',
        ],
        default => [
            'surface' => 'bg-fase-cierre-fondo text-fase-cierre',
            'tabBg' => '#e2e4ea',
            'bar' => 'bg-fase-cierre',
        ],
    };
@endphp

<article class="project-folder-wrap anim-stagger group" style="--stagger: {{ $index }};">
    {{-- Solapa trasera con curva orgánica suave --}}
    <div class="project-folder-header">
        <div class="project-folder-tab {{ $theme['surface'] }}" style="background-color: {{ $theme['tabBg'] }};">
            @if($isClosed)
                <x-icon name="lock" size="size-3.5" />
            @endif
            <span>{{ $phase->label() }}</span>
        </div>
        <svg class="project-folder-shoulder" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M0 0C9 0 12 24 24 24H0V0Z" fill="{{ $theme['tabBg'] }}" />
        </svg>
    </div>

    {{-- Hojas de documentos que asoman al pasar el cursor o enfocar --}}
    <div class="project-folder-sheets" aria-hidden="true">
        <span class="project-folder-sheet project-folder-sheet--back"></span>
        <span class="project-folder-sheet project-folder-sheet--front"></span>
    </div>

    {{-- Bolsillo frontal de la carpeta --}}
    <div class="project-folder flex-1 p-4 sm:p-5 {{ $theme['surface'] }}">
        <div class="flex items-center justify-between gap-2">
            <x-status-badge :setting="$statusSetting" />
            <span class="rounded-full bg-white/80 px-2.5 py-0.5 font-mono text-xs font-bold text-texto">
                {{ $mandatoryDone }}/{{ $mandatoryTotal }}
            </span>
        </div>

        <h3 class="mt-3.5 min-h-[2.75rem] text-[15px] font-bold leading-snug text-texto line-clamp-2">
            <a href="{{ route('projects.show', $project) }}"
               class="no-underline after:absolute after:inset-0 after:rounded-[18px] focus-visible:outline-none">
                {{ $project->name }}
            </a>
        </h3>

        <div class="mt-3">
            <div class="flex items-center justify-between text-xs text-texto-secundario">
                <span>Obligatorios de fase</span>
                <span class="font-mono font-semibold text-texto">{{ $progress }}%</span>
            </div>
            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-white/85" aria-hidden="true">
                <div class="anim-bar-grow h-full rounded-full {{ $theme['bar'] }}" style="width: {{ $progress }}%"></div>
            </div>
        </div>

        <div class="mt-4 flex items-center justify-between gap-2 border-t border-current/12 pt-3 text-xs text-texto">
            <div class="flex min-w-0 items-center gap-2">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-white text-[11px] font-bold text-texto shadow-2xs" aria-hidden="true">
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
