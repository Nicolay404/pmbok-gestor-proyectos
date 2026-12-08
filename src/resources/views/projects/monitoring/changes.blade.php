@extends('layouts.app')

@php
    $statusSetting = $statuses[$project->status->value];
    $frozen = $plan !== null && $plan->isFrozen();
    $kindLabels = collect($baselineKinds)->mapWithKeys(fn ($k) => [$k->value => $k->label()])->all();
@endphp

@section('titulo', $project->name.' | Solicitudes de cambio')
@section('migas', 'Portafolio / '.$project->name.' / Seguimiento / Solicitudes de cambio')
@section('encabezado', $project->name)

@section('acciones')
    <div class="flex flex-wrap items-center gap-2.5">
        <x-status-badge :setting="$statusSetting" />
        <a href="{{ route('monitoring.baselines', $project) }}"
           class="inline-flex min-h-11 items-center gap-1.5 rounded-full border border-texto-secundario bg-superficie px-4 text-sm font-medium text-texto no-underline transition hover:bg-fondo">
            <x-icon name="lock" size="size-4" />
            <span>Ver versiones de líneas base</span>
        </a>
    </div>
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="monitoring" />
        <x-monitoring-nav :project="$project" active="changes" />

        @if($errors->has('proposed_changes') || $errors->has('decision') || $errors->has('declaration'))
            <div role="alert" class="rounded-tarjeta border border-salud-rojo bg-salud-rojo-fondo p-4 text-sm text-salud-rojo">
                {{ $errors->first('proposed_changes') ?: ($errors->first('decision') ?: $errors->first('declaration')) }}
            </div>
        @endif

        <section aria-labelledby="cambios-resumen-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 id="cambios-resumen-titulo" class="text-xl font-bold text-texto">Control integrado de cambios</h2>
                    <p class="mt-1 text-sm text-texto-secundario">
                        Las líneas base aprobadas nunca se editan directamente. Toda modificación requiere una solicitud aprobada que genera la versión siguiente y conserva el historial.
                    </p>
                </div>

                @if($canManage && $counts['pending'] === 0 && ! $hasNoChangesDeclaration)
                    <form method="POST" action="{{ route('changes.none', $project) }}">
                        @csrf
                        <button type="submit"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-full border border-texto-secundario bg-superficie px-4 text-sm font-medium text-texto transition hover:bg-fondo">
                            <x-icon name="check" size="size-4" />
                            <span>Declarar sin cambios pendientes</span>
                        </button>
                    </form>
                @endif
            </div>

            @if($hasNoChangesDeclaration)
                <p role="status" class="mt-4 inline-flex items-center gap-2 rounded-full border border-salud-verde bg-salud-verde-fondo px-3.5 py-1.5 text-xs font-semibold text-salud-verde">
                    <x-icon name="check-circle" size="size-4" />
                    <span>Declarado: sin solicitudes de cambio pendientes.</span>
                </p>
            @endif

            <search aria-label="Filtrar solicitudes de cambio por estado" class="mt-4">
                <form method="GET" action="{{ route('changes.index', $project) }}" class="flex flex-wrap items-end gap-3">
                    <div>
                        <label for="filtro-estado-cambio" class="block text-xs font-semibold text-texto">Estado</label>
                        <select id="filtro-estado-cambio" name="estado"
                                class="mt-1 block min-h-11 rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm text-texto">
                            <option value="">Todos ({{ $counts['total'] }})</option>
                            @foreach ($statusOptions as $opt)
                                <option value="{{ $opt->value }}" @selected($statusFilter === $opt->value)>
                                    {{ $opt->label() }} ({{ $counts[$opt->value] }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">
                        Filtrar
                    </button>
                </form>
            </search>
        </section>

        @if($canManage && $frozen)
            <details class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6" @if($errors->any()) open @endif>
                <summary class="cursor-pointer text-base font-bold text-primario">Nueva solicitud de cambio</summary>

                <form method="POST" action="{{ route('changes.store', $project) }}" class="mt-4 space-y-4">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="cr-title" class="block text-sm font-semibold text-texto">Título *</label>
                            <input id="cr-title" type="text" name="title" value="{{ old('title') }}" required maxlength="160"
                                   @error('title') aria-invalid="true" aria-describedby="cr-title-err" @enderror
                                   class="mt-1 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm text-texto" />
                            @error('title')<p id="cr-title-err" role="alert" class="mt-1 text-xs text-salud-rojo">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="cr-desc" class="block text-sm font-semibold text-texto">Descripción del cambio *</label>
                            <textarea id="cr-desc" name="description" rows="3" required
                                      class="mt-1 block w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm text-texto">{{ old('description') }}</textarea>
                        </div>

                        <div>
                            <label for="cr-just" class="block text-sm font-semibold text-texto">Justificación *</label>
                            <textarea id="cr-just" name="justification" rows="3" required
                                      class="mt-1 block w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm text-texto">{{ old('justification') }}</textarea>
                        </div>
                    </div>

                    <fieldset class="rounded-xl border border-borde bg-fondo/40 p-4">
                        <legend class="px-1 text-sm font-semibold text-texto">Líneas base afectadas *</legend>
                        <div class="mt-2 flex flex-wrap gap-4">
                            @foreach ($baselineKinds as $kind)
                                <label class="inline-flex min-h-10 items-center gap-2 text-sm text-texto">
                                    <input type="checkbox" name="affected_baselines[]" value="{{ $kind->value }}"
                                           @checked(in_array($kind->value, (array) old('affected_baselines', []), true)) />
                                    <span>{{ $kind->label() }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="imp-scope" class="block text-xs font-semibold text-texto">Impacto en alcance *</label>
                            <textarea id="imp-scope" name="impact_scope" rows="2" required
                                      class="mt-1 block w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm text-texto">{{ old('impact_scope') }}</textarea>
                        </div>
                        <div>
                            <label for="imp-sched" class="block text-xs font-semibold text-texto">Impacto en cronograma *</label>
                            <textarea id="imp-sched" name="impact_schedule" rows="2" required
                                      class="mt-1 block w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm text-texto">{{ old('impact_schedule') }}</textarea>
                        </div>
                        <div>
                            <label for="imp-cost" class="block text-xs font-semibold text-texto">Impacto en costo *</label>
                            <textarea id="imp-cost" name="impact_cost" rows="2" required
                                      class="mt-1 block w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm text-texto">{{ old('impact_cost') }}</textarea>
                        </div>
                    </div>

                    <div class="grid gap-4 lg:grid-cols-3">
                        <fieldset class="rounded-xl border border-borde p-3.5">
                            <legend class="px-1 text-xs font-bold text-texto">Cambio en alcance (si aplica)</legend>
                            <div class="mt-2 space-y-2.5 text-xs">
                                <div>
                                    <label for="sc-act" class="block font-semibold text-texto">Acción</label>
                                    <select id="sc-act" name="scope_action" class="mt-1 block min-h-10 w-full rounded-lg border border-texto-secundario bg-superficie px-2 py-1.5 text-sm">
                                        <option value="">Ninguna</option>
                                        <option value="add_item" @selected(old('scope_action') === 'add_item')>Añadir elemento</option>
                                        <option value="update_item" @selected(old('scope_action') === 'update_item')>Actualizar elemento</option>
                                        <option value="update_statement" @selected(old('scope_action') === 'update_statement')>Actualizar declaración</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="sc-kind" class="block font-semibold text-texto">Tipo (para nuevo)</label>
                                    <select id="sc-kind" name="scope_kind" class="mt-1 block min-h-10 w-full rounded-lg border border-texto-secundario bg-superficie px-2 py-1.5 text-sm">
                                        <option value="wbs">EDT</option>
                                        <option value="backlog">Backlog</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="sc-item" class="block font-semibold text-texto">Elemento existente</label>
                                    <select id="sc-item" name="scope_item_id" class="mt-1 block min-h-10 w-full rounded-lg border border-texto-secundario bg-superficie px-2 py-1.5 text-sm">
                                        <option value="">Selecciona si actualizas</option>
                                        @foreach ($plan->scope_items as $item)
                                            <option value="{{ $item['id'] }}">{{ $item['name'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="sc-name" class="block font-semibold text-texto">Nombre del elemento</label>
                                    <input id="sc-name" type="text" name="scope_name" value="{{ old('scope_name') }}" class="mt-1 block min-h-10 w-full rounded-lg border border-texto-secundario bg-superficie px-2 py-1.5 text-sm" />
                                </div>
                                <div>
                                    <label for="sc-inc" class="block font-semibold text-texto">Declaración incluye</label>
                                    <input id="sc-inc" type="text" name="scope_included" value="{{ old('scope_included') }}" class="mt-1 block min-h-10 w-full rounded-lg border border-texto-secundario bg-superficie px-2 py-1.5 text-sm" />
                                </div>
                            </div>
                        </fieldset>

                        <fieldset class="rounded-xl border border-borde p-3.5">
                            <legend class="px-1 text-xs font-bold text-texto">Cambio en cronograma (si aplica)</legend>
                            <div class="mt-2 space-y-2.5 text-xs">
                                <div>
                                    <label for="sch-act" class="block font-semibold text-texto">Acción</label>
                                    <select id="sch-act" name="schedule_action" class="mt-1 block min-h-10 w-full rounded-lg border border-texto-secundario bg-superficie px-2 py-1.5 text-sm">
                                        <option value="">Ninguna</option>
                                        <option value="update_activity" @selected(old('schedule_action') === 'update_activity')>Reprogramar actividad</option>
                                        <option value="add_activity" @selected(old('schedule_action') === 'add_activity')>Añadir actividad</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="sch-id" class="block font-semibold text-texto">Actividad existente</label>
                                    <select id="sch-id" name="schedule_activity_id" class="mt-1 block min-h-10 w-full rounded-lg border border-texto-secundario bg-superficie px-2 py-1.5 text-sm">
                                        <option value="">Selecciona si reprogramas</option>
                                        @foreach ($plan->activities as $act)
                                            <option value="{{ $act['id'] }}">{{ $act['name'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="sch-name" class="block font-semibold text-texto">Nombre (si es nueva)</label>
                                    <input id="sch-name" type="text" name="schedule_name" value="{{ old('schedule_name') }}" class="mt-1 block min-h-10 w-full rounded-lg border border-texto-secundario bg-superficie px-2 py-1.5 text-sm" />
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label for="sch-start" class="block font-semibold text-texto">Inicio</label>
                                        <input id="sch-start" type="date" name="schedule_start" value="{{ old('schedule_start') }}" class="mt-1 block min-h-10 w-full rounded-lg border border-texto-secundario bg-superficie px-2 py-1.5 font-mono text-xs" />
                                    </div>
                                    <div>
                                        <label for="sch-end" class="block font-semibold text-texto">Fin</label>
                                        <input id="sch-end" type="date" name="schedule_end" value="{{ old('schedule_end') }}" class="mt-1 block min-h-10 w-full rounded-lg border border-texto-secundario bg-superficie px-2 py-1.5 font-mono text-xs" />
                                    </div>
                                </div>
                            </div>
                        </fieldset>

                        <fieldset class="rounded-xl border border-borde p-3.5">
                            <legend class="px-1 text-xs font-bold text-texto">Cambio en costo (si aplica)</legend>
                            <div class="mt-2 space-y-2.5 text-xs">
                                <div>
                                    <label for="co-act" class="block font-semibold text-texto">Acción</label>
                                    <select id="co-act" name="cost_action" class="mt-1 block min-h-10 w-full rounded-lg border border-texto-secundario bg-superficie px-2 py-1.5 text-sm">
                                        <option value="">Ninguna</option>
                                        <option value="update_line" @selected(old('cost_action') === 'update_line')>Ajustar partida</option>
                                        <option value="add_line" @selected(old('cost_action') === 'add_line')>Añadir partida</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="co-line" class="block font-semibold text-texto">Partida existente</label>
                                    <select id="co-line" name="cost_line_id" class="mt-1 block min-h-10 w-full rounded-lg border border-texto-secundario bg-superficie px-2 py-1.5 text-sm">
                                        <option value="">Selecciona si ajustas</option>
                                        @foreach ($plan->budget_lines as $line)
                                            <option value="{{ $line['id'] }}">{{ $line['description'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="co-activity" class="block font-semibold text-texto">Actividad (si es nueva)</label>
                                    <select id="co-activity" name="cost_activity_id" class="mt-1 block min-h-10 w-full rounded-lg border border-texto-secundario bg-superficie px-2 py-1.5 text-sm">
                                        <option value="">Selecciona actividad</option>
                                        @foreach ($plan->activities as $act)
                                            <option value="{{ $act['id'] }}">{{ $act['name'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="co-cat" class="block font-semibold text-texto">Categoría</label>
                                    <select id="co-cat" name="cost_category" class="mt-1 block min-h-10 w-full rounded-lg border border-texto-secundario bg-superficie px-2 py-1.5 text-sm">
                                        @foreach ($budgetCategories as $cat)
                                            <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="co-desc" class="block font-semibold text-texto">Descripción (si es nueva)</label>
                                    <input id="co-desc" type="text" name="cost_description" value="{{ old('cost_description') }}" class="mt-1 block min-h-10 w-full rounded-lg border border-texto-secundario bg-superficie px-2 py-1.5 text-sm" />
                                </div>
                                <div>
                                    <label for="co-amt" class="block font-semibold text-texto">Monto en dólares (ej. 2500.00)</label>
                                    <input id="co-amt" type="text" inputmode="decimal" name="cost_amount" value="{{ old('cost_amount') }}" class="mt-1 block min-h-10 w-full rounded-lg border border-texto-secundario bg-superficie px-2 py-1.5 font-mono text-sm" />
                                </div>
                            </div>
                        </fieldset>
                    </div>

                    <button type="submit" class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-6 text-sm font-semibold text-white hover:bg-primario-hover">
                        <x-icon name="plus" size="size-4" />
                        <span>Registrar solicitud de cambio</span>
                    </button>
                </form>
            </details>
        @elseif(! $frozen)
            <div class="rounded-tarjeta border border-dashed border-borde bg-fondo/50 p-6 text-center text-sm text-texto-secundario">
                Las solicitudes de cambio solo se habilitan cuando el proyecto tiene líneas base congeladas desde Planificación.
            </div>
        @endif

        <section aria-labelledby="lista-cambios-titulo" class="space-y-4">
            <h2 id="lista-cambios-titulo" class="text-lg font-bold text-texto">Solicitudes registradas</h2>
            @forelse ($changeRequests as $cr)
                <article class="rounded-tarjeta border border-borde bg-superficie p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-bold text-primario">{{ $cr->code }}</span>
                                <h3 class="text-base font-bold text-texto">{{ $cr->title }}</h3>
                            </div>
                            <p class="mt-1 text-xs text-texto-secundario">
                                Líneas base afectadas:
                                {{ collect((array) $cr->affected_baselines)->map(fn (string $k) => $kindLabels[$k] ?? $k)->implode(', ') }}
                            </p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold {{ $cr->status->badgeClasses() }}">
                            <x-icon :name="$cr->status->icon()" size="size-3.5" />
                            <span>{{ $cr->status->label() }}</span>
                        </span>
                    </div>

                    <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-semibold text-texto-secundario">Descripción</dt>
                            <dd class="mt-0.5 text-texto">{{ $cr->description }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-texto-secundario">Justificación</dt>
                            <dd class="mt-0.5 text-texto">{{ $cr->justification }}</dd>
                        </div>
                    </dl>

                    <div class="mt-3 grid gap-3 rounded-xl bg-fondo/50 p-3.5 text-xs sm:grid-cols-3">
                        <div><strong class="block text-texto">Impacto en alcance</strong><span class="text-texto-secundario">{{ $cr->impact['scope'] ?? '' }}</span></div>
                        <div><strong class="block text-texto">Impacto en cronograma</strong><span class="text-texto-secundario">{{ $cr->impact['schedule'] ?? '' }}</span></div>
                        <div><strong class="block text-texto">Impacto en costo</strong><span class="text-texto-secundario">{{ $cr->impact['cost'] ?? '' }}</span></div>
                    </div>

                    @if($cr->decision !== null)
                        <div class="mt-4 rounded-xl border border-borde bg-fondo/30 p-3.5 text-xs text-texto">
                            <p>
                                <strong>Decisión:</strong> {{ $cr->status->label() }} por
                                <strong>{{ $cr->decision['approver']['name'] ?? 'Interesado' }}</strong> ({{ $cr->decision['approver']['role'] ?? '' }})
                                el <time class="font-mono">{{ $cr->decision['decided_on'] ?? '' }}</time>.
                            </p>
                            @if(! empty($cr->decision['comment']))
                                <p class="mt-1 text-texto-secundario">{{ $cr->decision['comment'] }}</p>
                            @endif
                            @if(! empty($cr->resulting_baselines))
                                <p class="mt-1 font-semibold text-primario">
                                    Versiones generadas:
                                    @foreach ($cr->resulting_baselines as $kindKey => $ver)
                                        <span class="mr-2 font-mono">{{ $kindLabels[$kindKey] ?? $kindKey }} v{{ $ver }}</span>
                                    @endforeach
                                </p>
                            @endif
                            @if(! empty($cr->decision['attachment']))
                                <a href="{{ route('changes.attachment', [$project, $cr]) }}" class="mt-2 inline-flex min-h-10 items-center gap-1.5 font-semibold text-primario underline">
                                    <x-icon name="paperclip" size="size-4" />
                                    <span>Descargar evidencia ({{ $cr->decision['attachment']['original_name'] ?? 'adjunto' }})</span>
                                </a>
                            @endif
                        </div>
                    @elseif($canManage)
                        <form method="POST" action="{{ route('changes.decide', [$project, $cr]) }}" enctype="multipart/form-data"
                              class="mt-4 grid gap-3 rounded-xl border border-borde bg-fondo/40 p-4 sm:grid-cols-2 lg:grid-cols-4">
                            @csrf
                            <div>
                                <label for="dec-{{ $cr->id }}" class="block text-xs font-semibold text-texto">Decisión *</label>
                                <select id="dec-{{ $cr->id }}" name="decision" required class="mt-1 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm">
                                    <option value="approve">Aprobar (genera nueva versión)</option>
                                    <option value="reject">Rechazar (sin cambios en línea base)</option>
                                </select>
                            </div>
                            <div>
                                <label for="stk-{{ $cr->id }}" class="block text-xs font-semibold text-texto">Interesado aprobador *</label>
                                <select id="stk-{{ $cr->id }}" name="stakeholder_id" required class="mt-1 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm">
                                    @foreach ($activeStakeholders as $stakeholder)
                                        <option value="{{ $stakeholder->id }}">{{ $stakeholder->name }} ({{ $stakeholder->role }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="date-{{ $cr->id }}" class="block text-xs font-semibold text-texto">Fecha de decisión *</label>
                                <input id="date-{{ $cr->id }}" type="date" name="decided_on" value="{{ now()->toDateString() }}" required
                                       class="mt-1 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 font-mono text-sm" />
                            </div>
                            <div>
                                <label for="att-{{ $cr->id }}" class="block text-xs font-semibold text-texto">Evidencia opcional (PDF/imagen)</label>
                                <input id="att-{{ $cr->id }}" type="file" name="attachment" accept=".pdf,.png,.jpg,.jpeg,.webp"
                                       class="mt-1 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-2 py-2 text-xs" />
                            </div>
                            <div class="sm:col-span-2 lg:col-span-3">
                                <label for="com-{{ $cr->id }}" class="block text-xs font-semibold text-texto">Comentario (obligatorio al rechazar)</label>
                                <input id="com-{{ $cr->id }}" type="text" name="comment" maxlength="2000"
                                       class="mt-1 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm" />
                            </div>
                            <div class="flex items-end">
                                <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-full bg-primario px-4 text-sm font-semibold text-white hover:bg-primario-hover">
                                    Registrar decisión
                                </button>
                            </div>
                        </form>
                    @endif
                </article>
            @empty
                <p class="rounded-tarjeta border border-dashed border-borde bg-fondo/40 p-6 text-center text-sm text-texto-secundario">
                    Todavía no existen solicitudes de cambio registradas para este proyecto.
                </p>
            @endforelse
        </section>
    </div>
@endsection
