@extends('layouts.app')

@php
    $isSuperadmin = $user->isSuperadmin();
    $phasePalette = [
        'initiation' => [
            'track' => 'bg-fase-inicio-fondo',
            'fill' => 'bg-fase-inicio',
            'stroke' => 'var(--color-fase-inicio)',
            'strokeTrack' => 'var(--color-fase-inicio-fondo)',
            'badge' => 'bg-fase-inicio-fondo text-fase-inicio',
        ],
        'planning' => [
            'track' => 'bg-fase-planificacion-fondo',
            'fill' => 'bg-fase-planificacion',
            'stroke' => 'var(--color-fase-planificacion)',
            'strokeTrack' => 'var(--color-fase-planificacion-fondo)',
            'badge' => 'bg-fase-planificacion-fondo text-fase-planificacion',
        ],
        'execution' => [
            'track' => 'bg-fase-ejecucion-fondo',
            'fill' => 'bg-fase-ejecucion',
            'stroke' => 'var(--color-fase-ejecucion)',
            'strokeTrack' => 'var(--color-fase-ejecucion-fondo)',
            'badge' => 'bg-fase-ejecucion-fondo text-fase-ejecucion',
        ],
        'monitoring_control' => [
            'track' => 'bg-fase-seguimiento-fondo',
            'fill' => 'bg-fase-seguimiento',
            'stroke' => 'var(--color-fase-seguimiento)',
            'strokeTrack' => 'var(--color-fase-seguimiento-fondo)',
            'badge' => 'bg-fase-seguimiento-fondo text-fase-seguimiento',
        ],
        'closing' => [
            'track' => 'bg-fase-cierre-fondo',
            'fill' => 'bg-fase-cierre',
            'stroke' => 'var(--color-fase-cierre)',
            'strokeTrack' => 'var(--color-fase-cierre-fondo)',
            'badge' => 'bg-fase-cierre-fondo text-fase-cierre',
        ],
    ];
@endphp

@section('titulo', 'Inicio')
@section('migas', 'Inicio')
@section('encabezado', 'Panel de inicio')

@section('acciones')
    @if ($isSuperadmin && Route::has('projects.create'))
        <a href="{{ route('projects.create') }}"
           class="inline-flex min-h-11 items-center gap-2 rounded-full bg-primario px-5 py-2 text-sm font-semibold text-white no-underline transition hover:bg-primario-hover active:scale-[0.985]">
            <x-icon name="plus" size="size-4" />
            <span>Crear proyecto</span>
        </a>
    @elseif (Route::has('projects.index'))
        <a href="{{ route('projects.index') }}"
           class="inline-flex min-h-11 items-center gap-2 rounded-full bg-primario px-5 py-2 text-sm font-semibold text-white no-underline transition hover:bg-primario-hover active:scale-[0.985]">
            <x-icon name="folder" size="size-4" />
            <span>Ver mis proyectos</span>
        </a>
    @endif
@endsection

@section('contenido')
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Columna principal (8 columnas en escritorio) --}}
        <div class="space-y-6 lg:col-span-8">
            {{-- Bloque A: Hero morado protagonista con ilustración 3D matte --}}
            <section aria-labelledby="hero-saludo"
                     class="hero-banner anim-card-enter relative overflow-hidden rounded-contenedor bg-gradient-to-br from-sidebar-profundo via-sidebar to-primario p-6 text-white shadow-lg shadow-primario/15 sm:p-7">
                {{-- Imagen de fondo alineada a la derecha con fundido suave al morado --}}
                <img src="{{ asset('images/inicio-hero.jpg') }}"
                     alt=""
                     aria-hidden="true"
                     width="640"
                     height="360"
                     loading="eager"
                     fetchpriority="high"
                     class="pointer-events-none absolute inset-y-0 right-0 hidden h-full w-3/5 object-cover object-center opacity-95 sm:block">
                <div class="pointer-events-none absolute inset-0 hidden bg-gradient-to-r from-sidebar-profundo via-sidebar/95 via-55% to-transparent sm:block" aria-hidden="true"></div>

                <div class="relative z-10 max-w-lg">
                    <div class="inline-flex items-center gap-1.5 rounded-full border border-sidebar-borde bg-sidebar-profundo px-3 py-1 text-xs font-semibold text-sidebar-texto-suave">
                        <x-icon name="check-circle" size="size-3.5" />
                        <span>{{ $isSuperadmin ? 'Oficina de Proyectos (PMO)' : 'Gestión de Proyectos' }} · {{ $user->role->label() }}</span>
                    </div>

                    <p class="mt-3 text-sm font-medium text-sidebar-texto-suave">Hola, {{ $user->name }}</p>
                    <h2 id="hero-saludo" class="mt-1 text-2xl font-bold leading-tight tracking-tight text-white sm:text-3xl">
                        @if ($isSuperadmin)
                            Gobierna el portafolio con trazabilidad en cada fase
                        @else
                            Completa tus entregables y avanza cada fase a tiempo
                        @endif
                    </h2>

                    <p class="mt-2.5 text-sm leading-relaxed text-sidebar-texto-suave">
                        @if ($isSuperadmin)
                            Supervisa el avance de todos los proyectos bajo PMBOK 7, detecta bloqueos a tiempo y respalda cada decisión con evidencia auditada.
                        @else
                            Prioriza los artefactos obligatorios de tus proyectos asignados, registra el progreso diario y solicita aprobaciones de paso sin retrasos.
                        @endif
                    </p>

                    <div class="mt-5 flex flex-wrap gap-3">
                        @if ($isSuperadmin)
                            @if (Route::has('projects.index'))
                                <a href="{{ route('projects.index') }}"
                                   class="inline-flex min-h-11 items-center gap-2 rounded-full bg-white px-5 py-2.5 text-sm font-semibold text-primario-hover no-underline shadow-xs transition hover:bg-primario-suave active:scale-[0.985]">
                                    <x-icon name="folder" size="size-4" />
                                    <span>Ver portafolio</span>
                                </a>
                            @endif
                            @if (Route::has('scorecards.index'))
                                <a href="{{ route('scorecards.index') }}"
                                   class="inline-flex min-h-11 items-center gap-2 rounded-full border border-sidebar-texto-suave/60 bg-sidebar-profundo px-5 py-2.5 text-sm font-semibold text-white no-underline transition hover:bg-sidebar active:scale-[0.985]">
                                    <x-icon name="bar-chart" size="size-4" />
                                    <span>Cuadro de mando</span>
                                </a>
                            @endif
                        @else
                            @if (Route::has('projects.index'))
                                <a href="{{ route('projects.index') }}"
                                   class="inline-flex min-h-11 items-center gap-2 rounded-full bg-white px-5 py-2.5 text-sm font-semibold text-primario-hover no-underline shadow-xs transition hover:bg-primario-suave active:scale-[0.985]">
                                    <x-icon name="folder" size="size-4" />
                                    <span>Ver mis proyectos</span>
                                </a>
                            @endif
                            @if (Route::has('scorecards.index'))
                                <a href="{{ route('scorecards.index') }}"
                                   class="inline-flex min-h-11 items-center gap-2 rounded-full border border-sidebar-texto-suave/60 bg-sidebar-profundo px-5 py-2.5 text-sm font-semibold text-white no-underline transition hover:bg-sidebar active:scale-[0.985]">
                                    <x-icon name="bar-chart" size="size-4" />
                                    <span>Cuadro de mando</span>
                                </a>
                            @endif
                        @endif
                    </div>
                </div>
            </section>

            {{-- Bloque B: Franja de KPIs reales --}}
            <section aria-labelledby="kpis-inicio">
                <h2 id="kpis-inicio" class="sr-only">Indicadores principales</h2>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 {{ $isSuperadmin ? 'xl:grid-cols-4' : 'sm:grid-cols-3' }}">
                    <article class="anim-stagger rounded-tarjeta border border-borde bg-superficie p-4 sm:p-5" style="--stagger: 0;">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-semibold text-texto-secundario">Proyectos activos</p>
                            <span class="flex size-8 items-center justify-center rounded-xl bg-fase-inicio-fondo text-fase-inicio" aria-hidden="true">
                                <x-icon name="folder" size="size-4" />
                            </span>
                        </div>
                        <p class="mt-2 font-mono text-3xl font-bold tabular-nums text-texto">{{ $metrics['active_projects'] }}</p>
                        <p class="mt-1 text-xs text-texto-secundario">
                            {{ $isSuperadmin ? 'Iniciativas en curso del portafolio.' : 'Proyectos a tu cargo en seguimiento.' }}
                        </p>
                    </article>

                    <article class="anim-stagger rounded-tarjeta border border-borde bg-superficie p-4 sm:p-5" style="--stagger: 1;">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-semibold text-texto-secundario">Entregables pendientes</p>
                            <span class="flex size-8 items-center justify-center rounded-xl bg-fase-ejecucion-fondo text-fase-ejecucion" aria-hidden="true">
                                <x-icon name="clipboard" size="size-4" />
                            </span>
                        </div>
                        <p class="mt-2 font-mono text-3xl font-bold tabular-nums text-texto">{{ $metrics['pending_mandatory'] }}</p>
                        <p class="mt-1 text-xs text-texto-secundario">
                            {{ $isSuperadmin ? 'Artefactos críticos de fase actual.' : 'Requisitos antes de pedir aprobación.' }}
                        </p>
                    </article>

                    @if ($isSuperadmin && $summary !== null)
                        <article class="anim-stagger rounded-tarjeta border border-borde bg-superficie p-4 sm:p-5" style="--stagger: 2;">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-semibold text-texto-secundario">Usuarios activos</p>
                                <span class="flex size-8 items-center justify-center rounded-xl bg-fase-planificacion-fondo text-fase-planificacion" aria-hidden="true">
                                    <x-icon name="users" size="size-4" />
                                </span>
                            </div>
                            <p class="mt-2 font-mono text-3xl font-bold tabular-nums text-texto">{{ $summary['active_users'] }}</p>
                            <p class="mt-1 text-xs text-texto-secundario">
                                Incluye <span class="font-mono font-semibold text-texto">{{ $summary['active_managers'] }}</span> gerentes activos.
                            </p>
                        </article>

                        <article class="anim-stagger rounded-tarjeta border border-borde bg-superficie p-4 sm:p-5" style="--stagger: 3;">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-semibold text-texto-secundario">Eventos auditados</p>
                                <span class="flex size-8 items-center justify-center rounded-xl bg-fase-seguimiento-fondo text-fase-seguimiento" aria-hidden="true">
                                    <x-icon name="shield" size="size-4" />
                                </span>
                            </div>
                            <p class="mt-2 font-mono text-3xl font-bold tabular-nums text-texto">{{ $summary['audit_entries'] }}</p>
                            <p class="mt-1 text-xs text-texto-secundario">Acciones registradas con trazabilidad.</p>
                        </article>
                    @else
                        <article class="anim-stagger rounded-tarjeta border border-borde bg-superficie p-4 sm:p-5" style="--stagger: 2;">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-semibold text-texto-secundario">Listos para avanzar</p>
                                <span class="flex size-8 items-center justify-center rounded-xl bg-fase-seguimiento-fondo text-fase-seguimiento" aria-hidden="true">
                                    <x-icon name="check-circle" size="size-4" />
                                </span>
                            </div>
                            <p class="mt-2 font-mono text-3xl font-bold tabular-nums text-texto">{{ $metrics['ready_to_advance'] }}</p>
                            <p class="mt-1 text-xs text-texto-secundario">Proyectos con obligatorios completos.</p>
                        </article>
                    @endif
                </div>
            </section>

            {{-- Bloque C: Proyectos recientes / En curso con anillos de avance (ref-06) --}}
            <section aria-labelledby="proyectos-recientes" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 id="proyectos-recientes" class="text-base font-bold text-texto">
                            {{ $isSuperadmin ? 'Proyectos recientes del portafolio' : 'Tus proyectos en curso' }}
                        </h2>
                        <p class="mt-0.5 text-xs text-texto-secundario">
                            {{ $isSuperadmin ? 'Revisa las iniciativas con actividad reciente y verifica su fase actual.' : 'Retoma el trabajo donde lo dejaste y verifica tus próximos entregables.' }}
                        </p>
                    </div>
                    @if (Route::has('projects.index'))
                        <a href="{{ route('projects.index') }}" class="text-sm font-semibold text-primario no-underline hover:underline">
                            Ver todo
                        </a>
                    @endif
                </div>

                @if ($recentProjects === [])
                    <div class="mt-5 rounded-tarjeta border border-dashed border-borde bg-fondo/50 p-8 text-center">
                        <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-primario-suave text-primario" aria-hidden="true">
                            <x-icon name="folder" size="size-6" />
                        </span>
                        <h3 class="mt-3 text-sm font-bold text-texto">
                            {{ $isSuperadmin ? 'Aún no hay proyectos registrados' : 'Todavía no tienes proyectos asignados' }}
                        </h3>
                        <p class="mx-auto mt-1 max-w-md text-xs text-texto-secundario">
                            @if ($isSuperadmin)
                                Crea el primer proyecto para activar el flujo por fases PMBOK 7 y asignar un gerente responsable.
                            @else
                                Cuando la PMO te asigne un proyecto, aparecerá aquí con su fase activa y sus entregables obligatorios.
                            @endif
                        </p>
                        @if ($isSuperadmin && Route::has('projects.create'))
                            <a href="{{ route('projects.create') }}"
                               class="mt-4 inline-flex min-h-11 items-center gap-2 rounded-full bg-primario px-5 py-2 text-sm font-semibold text-white no-underline transition hover:bg-primario-hover">
                                <x-icon name="plus" size="size-4" />
                                <span>Crear primer proyecto</span>
                            </a>
                        @endif
                    </div>
                @else
                    <ul class="mt-4 space-y-3">
                        @foreach ($recentProjects as $item)
                            @php
                                $project = $item['project'];
                                $phaseKey = $project->current_phase->value;
                                $colors = $phasePalette[$phaseKey] ?? $phasePalette['initiation'];
                                $statusSetting = $statuses[$project->status->value] ?? null;
                                $percent = $item['progress'];
                            @endphp
                            <li class="anim-stagger flex flex-col gap-3 rounded-tarjeta border border-borde bg-fondo/40 p-4 transition hover:border-primario/45 sm:flex-row sm:items-center sm:justify-between"
                                style="--stagger: {{ $loop->index }};">
                                <div class="flex min-w-0 flex-1 items-center gap-3.5">
                                    <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl {{ $colors['badge'] }}" aria-hidden="true">
                                        <x-icon name="folder" size="size-5" />
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $colors['badge'] }}">
                                                {{ $project->current_phase->label() }}
                                            </span>
                                            @if ($statusSetting)
                                                <x-status-badge :setting="$statusSetting" />
                                            @endif
                                        </div>
                                        <p class="mt-1 truncate text-sm font-bold text-texto">{{ $project->name }}</p>
                                        <p class="truncate text-xs text-texto-secundario">
                                            {{ $isSuperadmin ? 'Gerente: '.$item['manager_name'] : 'Obligatorios de fase: '.$item['mandatory_done'].' de '.$item['mandatory_total'] }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between gap-4 sm:justify-end">
                                    <div class="flex items-center gap-2.5"
                                         role="progressbar"
                                         aria-valuenow="{{ $percent }}"
                                         aria-valuemin="0"
                                         aria-valuemax="100"
                                         aria-label="Avance de {{ $project->name }}: {{ $percent }}%">
                                        <svg class="size-11 -rotate-90" viewBox="0 0 36 36" aria-hidden="true">
                                            <circle cx="18" cy="18" r="15" fill="none" stroke="{{ $colors['strokeTrack'] }}" stroke-width="3.5" />
                                            <circle cx="18" cy="18" r="15" fill="none" stroke="{{ $colors['stroke'] }}" stroke-width="3.5"
                                                    stroke-linecap="round"
                                                    stroke-dasharray="94.25"
                                                    stroke-dashoffset="{{ round(94.25 - (94.25 * $percent / 100), 2) }}" />
                                        </svg>
                                        <div class="text-right">
                                            <span class="block font-mono text-sm font-bold text-texto">{{ $percent }}%</span>
                                            <span class="block font-mono text-[11px] text-texto-secundario">{{ $item['mandatory_done'] }}/{{ $item['mandatory_total'] }}</span>
                                        </div>
                                    </div>

                                    @if (Route::has('projects.show'))
                                        <a href="{{ route('projects.show', $project) }}"
                                           class="inline-flex min-h-11 shrink-0 items-center gap-1 rounded-full border border-borde bg-superficie px-4 py-2 text-xs font-semibold text-primario-hover no-underline transition hover:bg-primario-suave">
                                            <span>Abrir carpeta</span>
                                            <x-icon name="chevron-right" size="size-3.5" />
                                        </a>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        {{-- Panel lateral derecho (4 columnas en escritorio) --}}
        <aside aria-label="Resumen de fases y accesos rápidos" class="space-y-6 lg:col-span-4">
            {{-- Bloque D1: Distribución por las 5 fases PMBOK 7 --}}
            <section aria-labelledby="distribucion-fases" class="rounded-tarjeta border border-borde bg-superficie p-5">
                <h2 id="distribucion-fases" class="text-base font-bold text-texto">
                    {{ $isSuperadmin ? 'Distribución del portafolio por fase' : 'Tus proyectos por fase' }}
                </h2>
                <p class="mt-0.5 text-xs text-texto-secundario">
                    {{ $isSuperadmin ? 'Identifica dónde se concentra la carga entre las cinco fases.' : 'Visualiza en qué etapa avanza cada proyecto.' }}
                </p>

                <ol class="mt-4 space-y-3.5">
                    @foreach ($phaseDistribution as $row)
                        @php
                            $phase = $row['phase'];
                            $colors = $phasePalette[$phase->value] ?? $phasePalette['initiation'];
                        @endphp
                        <li>
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="font-semibold text-texto">{{ $phase->label() }}</span>
                                <span class="font-mono font-semibold text-texto-secundario">
                                    {{ $row['count'] }} ({{ $row['percent'] }}%)
                                </span>
                            </div>
                            <div class="mt-1.5 h-2.5 w-full overflow-hidden rounded-full {{ $colors['track'] }}" aria-hidden="true">
                                <div class="anim-bar-grow h-full rounded-full {{ $colors['fill'] }}" style="width: {{ $row['percent'] }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ol>

                <div class="mt-4 flex items-center justify-between border-t border-borde pt-3 text-xs text-texto-secundario">
                    <span>Total de proyectos</span>
                    <span class="font-mono text-sm font-bold text-texto">{{ $metrics['total_projects'] }}</span>
                </div>
            </section>

            {{-- Bloque D2: Acciones rápidas de gobierno / trabajo diario --}}
            <section aria-labelledby="accesos-rapidos" class="rounded-tarjeta border border-borde bg-superficie p-5">
                <h2 id="accesos-rapidos" class="text-base font-bold text-texto">
                    {{ $isSuperadmin ? 'Acciones de gobierno PMO' : 'Tu trabajo diario' }}
                </h2>
                <p class="mt-0.5 text-xs text-texto-secundario">
                    {{ $isSuperadmin ? 'Atajos frecuentes para administrar proyectos, accesos y auditoría.' : 'Atajos directos para completar entregables y consultar aprendizajes.' }}
                </p>

                <ul class="mt-4 space-y-2">
                    @if ($isSuperadmin)
                        @if (Route::has('projects.create'))
                            <li>
                                <a href="{{ route('projects.create') }}"
                                   class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-texto no-underline transition hover:bg-primario-suave/70">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-primario-suave text-primario" aria-hidden="true">
                                        <x-icon name="plus" size="size-4" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm font-semibold text-texto">Nuevo proyecto</span>
                                        <span class="block truncate text-xs text-texto-secundario">Crea un expediente con plantilla PMBOK 7.</span>
                                    </span>
                                    <x-icon name="chevron-right" size="size-4" class="text-texto-secundario" />
                                </a>
                            </li>
                        @endif
                        @if (Route::has('users.index'))
                            <li>
                                <a href="{{ route('users.index') }}"
                                   class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-texto no-underline transition hover:bg-primario-suave/70">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-primario-suave text-primario" aria-hidden="true">
                                        <x-icon name="users" size="size-4" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm font-semibold text-texto">Gestionar usuarios</span>
                                        <span class="block truncate text-xs text-texto-secundario">Asigna roles de PMO o gerentes activos.</span>
                                    </span>
                                    <x-icon name="chevron-right" size="size-4" class="text-texto-secundario" />
                                </a>
                            </li>
                        @endif
                        @if (Route::has('audit-logs.index'))
                            <li>
                                <a href="{{ route('audit-logs.index') }}"
                                   class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-texto no-underline transition hover:bg-primario-suave/70">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-primario-suave text-primario" aria-hidden="true">
                                        <x-icon name="shield" size="size-4" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm font-semibold text-texto">Consultar bitácora</span>
                                        <span class="block truncate text-xs text-texto-secundario">Audita aprobaciones y cambios de fase.</span>
                                    </span>
                                    <x-icon name="chevron-right" size="size-4" class="text-texto-secundario" />
                                </a>
                            </li>
                        @endif
                        @if (Route::has('templates.index'))
                            <li>
                                <a href="{{ route('templates.index') }}"
                                   class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-texto no-underline transition hover:bg-primario-suave/70">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-primario-suave text-primario" aria-hidden="true">
                                        <x-icon name="clipboard" size="size-4" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm font-semibold text-texto">Plantilla de entregables</span>
                                        <span class="block truncate text-xs text-texto-secundario">Define artefactos obligatorios por fase.</span>
                                    </span>
                                    <x-icon name="chevron-right" size="size-4" class="text-texto-secundario" />
                                </a>
                            </li>
                        @endif
                    @else
                        @if (Route::has('projects.index'))
                            <li>
                                <a href="{{ route('projects.index') }}"
                                   class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-texto no-underline transition hover:bg-primario-suave/70">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-primario-suave text-primario" aria-hidden="true">
                                        <x-icon name="folder" size="size-4" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm font-semibold text-texto">Ver mis proyectos</span>
                                        <span class="block truncate text-xs text-texto-secundario">Filtra tus carpetas por fase o estado.</span>
                                    </span>
                                    <x-icon name="chevron-right" size="size-4" class="text-texto-secundario" />
                                </a>
                            </li>
                        @endif
                        @if (Route::has('scorecards.index'))
                            <li>
                                <a href="{{ route('scorecards.index') }}"
                                   class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-texto no-underline transition hover:bg-primario-suave/70">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-primario-suave text-primario" aria-hidden="true">
                                        <x-icon name="bar-chart" size="size-4" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm font-semibold text-texto">Cuadro de mando</span>
                                        <span class="block truncate text-xs text-texto-secundario">Revisa KPIs e indicadores de salud.</span>
                                    </span>
                                    <x-icon name="chevron-right" size="size-4" class="text-texto-secundario" />
                                </a>
                            </li>
                        @endif
                        @if (Route::has('lessons.library'))
                            <li>
                                <a href="{{ route('lessons.library') }}"
                                   class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-texto no-underline transition hover:bg-primario-suave/70">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-primario-suave text-primario" aria-hidden="true">
                                        <x-icon name="file-text" size="size-4" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm font-semibold text-texto">Lecciones aprendidas</span>
                                        <span class="block truncate text-xs text-texto-secundario">Consulta aprendizajes de proyectos cerrados.</span>
                                    </span>
                                    <x-icon name="chevron-right" size="size-4" class="text-texto-secundario" />
                                </a>
                            </li>
                        @endif
                    @endif
                </ul>
            </section>
        </aside>
    </div>
@endsection
