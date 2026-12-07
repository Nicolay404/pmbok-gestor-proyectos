@extends('layouts.app')

@php
    $canEdit = auth()->user()->can('editBaselines', [\App\Models\ProjectPlan::class, $project]);
    $statusSetting = $statuses[$project->status->value];
    $frozen = $plan !== null && ! $plan->isOpen();
    $editable = $canEdit && ! $frozen;
    $version = $plan?->version ?? 0;
    $approach = $plan?->approach;
    $statement = $plan?->scope_statement ?? ['included' => null, 'excluded' => null];
    $canAddWbs = $editable && $approach?->allowsKind(\App\Enums\ScopeItemKind::Wbs);
    $canAddBacklog = $editable && $approach?->allowsKind(\App\Enums\ScopeItemKind::Backlog);
    $action = 'inline-flex min-h-11 items-center gap-1 rounded-full border border-borde bg-superficie px-3 text-xs font-medium text-texto hover:bg-fondo';
    $danger = 'inline-flex min-h-11 items-center gap-1 rounded-full border border-salud-rojo bg-superficie px-3 text-xs font-medium text-salud-rojo hover:bg-salud-rojo-fondo';
    $primary = 'inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-5 text-sm font-semibold text-white transition hover:bg-primario-hover';
@endphp

@section('titulo', $project->name.' | Alcance')
@section('migas', 'Portafolio / '.$project->name.' / Planificación / Alcance')
@section('encabezado', $project->name)

@section('acciones')
    <div class="flex flex-wrap items-center gap-2.5">
        <x-status-badge :setting="$statusSetting" />
    </div>
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="planning" />
        <x-planning-nav :project="$project" active="scope" />

        @unless($project->status->allowsWork())
            <div class="flex items-start gap-3 rounded-tarjeta border border-salud-ambar bg-salud-ambar-fondo p-4 text-sm text-salud-ambar">
                <x-icon name="lock" size="size-5" class="mt-0.5" />
                <p><strong>Proyecto {{ $statusSetting->label }}:</strong> el alcance está en solo lectura.</p>
            </div>
        @endunless

        @if($frozen)
            <div class="flex items-start gap-3 rounded-tarjeta border border-primario bg-primario-suave/40 p-4 text-sm text-texto">
                <x-icon name="lock" size="size-5" class="mt-0.5 text-primario" />
                <p><strong>Línea base de alcance {{ $plan->status->label() }}:</strong> los cambios se tramitan como solicitud de cambio.</p>
            </div>
        @endif

        <section aria-labelledby="declaracion-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 id="declaracion-titulo" class="text-xl font-bold text-texto">Declaración de alcance</h2>
                    <p class="mt-1 max-w-prose text-sm text-texto-secundario">Qué incluye el proyecto y qué queda fuera.</p>
                </div>
                @if($editable)
                    <button type="button" data-open-dialog="dlg-scope-statement" class="{{ $action }}">
                        <x-icon name="pencil" size="size-3.5" /><span>Editar declaración</span>
                    </button>
                @endif
            </div>

            <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-sm font-semibold text-texto-secundario">Incluye</dt>
                    <dd class="mt-1 whitespace-pre-line text-texto">{{ $statement['included'] ?? 'Sin completar' }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-semibold text-texto-secundario">Excluye</dt>
                    <dd class="mt-1 whitespace-pre-line text-texto">{{ $statement['excluded'] ?? 'Sin completar' }}</dd>
                </div>
            </dl>
        </section>

        @if($approach === null)
            <section aria-labelledby="sin-enfoque-titulo" class="rounded-tarjeta border border-dashed border-borde bg-fondo/40 p-8 text-center">
                <x-icon name="clipboard" size="size-8" class="mx-auto text-texto-secundario" />
                <h2 id="sin-enfoque-titulo" class="mt-3 font-semibold text-texto">Elige primero el enfoque de desarrollo</h2>
                <p class="mt-1 text-sm text-texto-secundario">El enfoque define si el alcance se describe con una EDT, con un backlog o con ambos.</p>
                <a href="{{ route('planning.show', $project) }}" class="mt-4 {{ $action }} no-underline">Ir al resumen de la planificación</a>
            </section>
        @endif

        @if($showWbs)
            <section aria-labelledby="edt-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 id="edt-titulo" class="text-xl font-bold text-texto">Estructura de desglose del trabajo (EDT)</h2>
                        <p class="mt-1 max-w-prose text-sm text-texto-secundario">Los elementos sin hijos son paquetes de trabajo.</p>
                    </div>
                    @if($canAddWbs)
                        <button type="button" data-open-dialog="dlg-scope-new-wbs" class="{{ $primary }}">
                            <x-icon name="plus" size="size-4" /><span>Añadir elemento a la EDT</span>
                        </button>
                    @endif
                </div>

                @if($outline === [])
                    <p class="mt-4 rounded-tarjeta border border-dashed border-borde bg-fondo/40 p-6 text-center text-sm text-texto-secundario">
                        Todavía no hay elementos en la EDT. Empieza por los grandes componentes del proyecto y descompónlos en paquetes de trabajo.
                    </p>
                @else
                    <ol class="mt-4 space-y-2">
                        @foreach ($outline as $row)
                            @php
                                $id = $row['id'];
                                $item = $row['item'];
                            @endphp
                            <li class="rounded-tarjeta border border-borde bg-fondo/40 p-3" style="margin-left: {{ ($row['depth'] - 1) * 1.5 }}rem">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-texto">
                                            <span class="font-mono text-sm text-primario">{{ $row['code'] }}</span>
                                            <span>{{ $item['name'] }}</span>
                                            @if($row['is_work_package'])
                                                <span class="ml-1.5 inline-flex items-center gap-1 rounded-full border border-borde bg-superficie px-2 py-0.5 text-[11px] font-semibold text-texto-secundario">
                                                    <x-icon name="check" size="size-3" /><span>Paquete de trabajo</span>
                                                </span>
                                            @endif
                                        </p>
                                        @if(! empty($item['description']))
                                            <p class="mt-1 text-sm text-texto-secundario">{{ $item['description'] }}</p>
                                        @endif
                                    </div>
                                    @if($editable)
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach (['up' => ['Subir', 'arrow-up'], 'down' => ['Bajar', 'arrow-down']] as $direction => [$label, $icon])
                                                <form method="POST" action="{{ route('scope.items.move', [$project, $id]) }}">
                                                    @csrf
                                                    <input type="hidden" name="version" value="{{ $version }}">
                                                    <input type="hidden" name="direction" value="{{ $direction }}">
                                                    <button type="submit" class="{{ $action }}">
                                                        <x-icon :name="$icon" size="size-3.5" /><span>{{ $label }}<span class="sr-only"> {{ $item['name'] }}</span></span>
                                                    </button>
                                                </form>
                                            @endforeach
                                            <button type="button" data-open-dialog="dlg-scope-edit-{{ $id }}" class="{{ $action }}">
                                                <x-icon name="pencil" size="size-3.5" /><span>Editar<span class="sr-only"> {{ $item['name'] }}</span></span>
                                            </button>
                                            <button type="button" data-open-dialog="dlg-scope-delete-{{ $id }}" class="{{ $danger }}">
                                                <x-icon name="trash" size="size-3.5" /><span>Eliminar<span class="sr-only"> {{ $item['name'] }}</span></span>
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        @endif

        @if($showBacklog)
            <section aria-labelledby="backlog-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 id="backlog-titulo" class="text-xl font-bold text-texto">Backlog priorizado</h2>
                        <p class="mt-1 max-w-prose text-sm text-texto-secundario">De arriba hacia abajo, de mayor a menor prioridad.</p>
                    </div>
                    @if($canAddBacklog)
                        <button type="button" data-open-dialog="dlg-scope-new-backlog" class="{{ $primary }}">
                            <x-icon name="plus" size="size-4" /><span>Añadir elemento al backlog</span>
                        </button>
                    @endif
                </div>

                @if($backlog === [])
                    <p class="mt-4 rounded-tarjeta border border-dashed border-borde bg-fondo/40 p-6 text-center text-sm text-texto-secundario">
                        Todavía no hay elementos en el backlog. Escribe las historias o funcionalidades y ordénalas por prioridad.
                    </p>
                @else
                    <ol class="mt-4 space-y-2">
                        @foreach ($backlog as $position => $item)
                            @php($id = $item['id'])
                            <li class="rounded-tarjeta border border-borde bg-fondo/40 p-3">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-texto">
                                            <span class="font-mono text-sm text-primario">#{{ $position + 1 }}</span>
                                            <span>{{ $item['name'] }}</span>
                                            @if(! empty($item['estimate']))
                                                <span class="ml-1.5 inline-flex items-center rounded-full border border-borde bg-superficie px-2 py-0.5 font-mono text-[11px] text-texto-secundario">{{ $item['estimate'] }} pt</span>
                                            @endif
                                        </p>
                                        @if(! empty($item['description']))
                                            <p class="mt-1 text-sm text-texto-secundario">{{ $item['description'] }}</p>
                                        @endif
                                        @if(! empty($item['acceptance_criterion']))
                                            <p class="mt-1 text-sm text-texto"><span class="font-semibold">Criterio de aceptación:</span> {{ $item['acceptance_criterion'] }}</p>
                                        @endif
                                    </div>
                                    @if($editable)
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach (['up' => ['Subir', 'arrow-up'], 'down' => ['Bajar', 'arrow-down']] as $direction => [$label, $icon])
                                                <form method="POST" action="{{ route('scope.items.move', [$project, $id]) }}">
                                                    @csrf
                                                    <input type="hidden" name="version" value="{{ $version }}">
                                                    <input type="hidden" name="direction" value="{{ $direction }}">
                                                    <button type="submit" class="{{ $action }}">
                                                        <x-icon :name="$icon" size="size-3.5" /><span>{{ $label }}<span class="sr-only"> {{ $item['name'] }}</span></span>
                                                    </button>
                                                </form>
                                            @endforeach
                                            <button type="button" data-open-dialog="dlg-scope-edit-{{ $id }}" class="{{ $action }}">
                                                <x-icon name="pencil" size="size-3.5" /><span>Editar<span class="sr-only"> {{ $item['name'] }}</span></span>
                                            </button>
                                            <button type="button" data-open-dialog="dlg-scope-delete-{{ $id }}" class="{{ $danger }}">
                                                <x-icon name="trash" size="size-3.5" /><span>Eliminar<span class="sr-only"> {{ $item['name'] }}</span></span>
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        @endif
    </div>

    @if($editable)
        @include('projects.planning.scope.partials.statement-dialog')
        @if($canAddWbs)
            @include('projects.planning.scope.partials.new-dialog', ['kind' => 'wbs'])
        @endif
        @if($canAddBacklog)
            @include('projects.planning.scope.partials.new-dialog', ['kind' => 'backlog'])
        @endif
        @foreach ($outline as $row)
            @include('projects.planning.scope.partials.item-dialogs', ['item' => $row['item'], 'code' => $row['code']])
        @endforeach
        @foreach ($backlog as $item)
            @include('projects.planning.scope.partials.item-dialogs', ['item' => $item, 'code' => null])
        @endforeach
    @endif
@endsection
