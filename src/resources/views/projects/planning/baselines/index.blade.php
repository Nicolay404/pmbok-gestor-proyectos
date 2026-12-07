@extends('layouts.app')

@php
    use App\Data\CharterData;
    use App\Models\Project as ProjectModel;

    $statusSetting = $statuses[$project->status->value];
    $frozen = $plan !== null && $plan->isFrozen();
    $scope = $baselines['scope'];
    $schedule = $baselines['schedule'];
    $cost = $baselines['cost'];
    $date = fn ($value, string $format = 'd/m/Y') => ProjectModel::toCarbon($value)?->format($format);
    $categoryLabels = collect(\App\Enums\BudgetCategory::cases())->mapWithKeys(fn ($category) => [$category->value => $category->label()])->all();
    $activityNames = collect($schedule?->snapshot['activities'] ?? [])->pluck('name', 'id')->all();
@endphp

@section('titulo', $project->name.' | Líneas base')
@section('migas', 'Portafolio / '.$project->name.' / Planificación / Líneas base')
@section('encabezado', $project->name)

@section('acciones')
    <div class="flex flex-wrap items-center gap-2.5">
        <x-status-badge :setting="$statusSetting" />
    </div>
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="planning" />
        <x-planning-nav :project="$project" active="baselines" />

        @if(! $frozen && $scope === null)
            @if($plan !== null && $plan->isOpen() && $project->current_phase === \App\Enums\Phase::Planning)
                <section class="rounded-tarjeta border border-borde bg-superficie p-6">
                    <h2 class="flex items-center gap-2 text-xl font-bold text-texto"><x-icon name="clock" size="size-5" /><span>Abiertas</span></h2>
                    <p class="mt-2 max-w-prose text-sm text-texto-secundario">
                        Las líneas base todavía no están congeladas. Se congelan al registrar la aprobación favorable del paso de Planificación a Ejecución.
                    </p>
                </section>
            @else
                <section class="rounded-tarjeta border border-dashed border-borde bg-fondo/40 p-8 text-center">
                    <x-icon name="alert-triangle" size="size-8" class="mx-auto text-texto-secundario" />
                    <h2 class="mt-3 font-semibold text-texto">Sin línea base registrada</h2>
                    <p class="mt-1 text-sm text-texto-secundario">Este proyecto no tiene líneas base de alcance, cronograma y costo.</p>
                </section>
            @endif
        @else
            @foreach (['scope' => ['Alcance', $scope], 'schedule' => ['Cronograma', $schedule], 'cost' => ['Costo', $cost]] as $key => [$label, $baseline])
                @continue($baseline === null)
                @php($approver = $baseline->source['approver'] ?? null)
                <section aria-labelledby="base-{{ $key }}-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <h2 id="base-{{ $key }}-titulo" class="text-xl font-bold text-texto">Línea base de {{ mb_strtolower($label) }}</h2>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-primario bg-primario-suave px-3 py-1 text-sm font-semibold text-primario">
                            <x-icon name="lock" size="size-4" /><span>Versión {{ $baseline->version }}</span>
                        </span>
                    </div>
                    <p class="mt-2 text-sm text-texto-secundario">
                        Congelada el <time datetime="{{ $baseline->frozen_at?->toDateString() }}">{{ $baseline->frozen_at?->format('d/m/Y') }}</time>.
                        @if($approver)
                            Aprobada por {{ $approver['name'] }} ({{ $approver['role'] }})@if($date($baseline->source['approved_on'] ?? null)) el {{ $date($baseline->source['approved_on']) }}@endif.
                        @endif
                    </p>

                    @if($key === 'scope')
                        @php($snapshot = $baseline->snapshot)
                        <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-sm font-semibold text-texto-secundario">Enfoque</dt>
                                <dd class="mt-1 text-texto">{{ \App\Enums\DevelopmentApproach::tryFrom($snapshot['approach'] ?? '')?->label() ?? 'Sin enfoque' }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-semibold text-texto-secundario">Incluye</dt>
                                <dd class="mt-1 whitespace-pre-line text-texto">{{ $snapshot['scope_statement']['included'] ?? 'Sin completar' }}</dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="text-sm font-semibold text-texto-secundario">Excluye</dt>
                                <dd class="mt-1 whitespace-pre-line text-texto">{{ $snapshot['scope_statement']['excluded'] ?? 'Sin completar' }}</dd>
                            </div>
                        </dl>
                        <h3 class="mt-5 text-sm font-semibold text-texto">Elementos de alcance</h3>
                        <ul class="mt-2 space-y-1 text-sm text-texto">
                            @forelse (collect($snapshot['items'] ?? [])->sortBy([['kind', 'desc'], ['position', 'asc']]) as $item)
                                <li><span class="font-mono text-primario">{{ $item['code'] ?? '#'.$item['position'] }}</span> {{ $item['name'] }} <span class="text-xs text-texto-secundario">({{ $item['kind'] === 'wbs' ? 'EDT' : 'backlog' }})</span></li>
                            @empty
                                <li class="text-texto-secundario">Sin elementos.</li>
                            @endforelse
                        </ul>
                    @elseif($key === 'schedule')
                        <div class="table-region mt-4 overflow-hidden rounded-tarjeta border border-borde">
                            <table class="w-full min-w-[640px] border-collapse text-left text-sm">
                                <caption class="sr-only">Actividades de la línea base de cronograma</caption>
                                <thead>
                                    <tr class="border-b border-borde bg-fondo/70 text-xs font-semibold text-texto-secundario">
                                        <th scope="col" class="px-4 py-3">Nombre</th>
                                        <th scope="col" class="px-4 py-3">Tipo</th>
                                        <th scope="col" class="px-4 py-3">Inicio</th>
                                        <th scope="col" class="px-4 py-3">Fin</th>
                                        <th scope="col" class="px-4 py-3">Predecesoras</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach (collect($baseline->snapshot['activities'] ?? [])->sortBy('order') as $activity)
                                        <tr class="border-b border-borde last:border-b-0">
                                            <th scope="row" class="px-4 py-3 font-semibold text-texto">{{ $activity['name'] }}</th>
                                            <td class="px-4 py-3">{{ ($activity['is_milestone'] ?? false) ? 'Hito' : 'Actividad' }}</td>
                                            <td class="px-4 py-3 font-mono">{{ $date($activity['start'] ?? null) }}</td>
                                            <td class="px-4 py-3 font-mono">{{ $date($activity['end'] ?? null) }}</td>
                                            <td class="px-4 py-3">{{ collect($activity['predecessor_ids'] ?? [])->map(fn ($id) => $activityNames[$id] ?? null)->filter()->implode(', ') ?: 'Ninguna' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="mt-4 text-sm text-texto-secundario">Presupuesto total</p>
                        <p class="font-mono text-3xl font-bold text-texto">{{ CharterData::formatBudget((int) ($baseline->snapshot['total_cents'] ?? 0)) }}</p>
                        <div class="table-region mt-4 overflow-hidden rounded-tarjeta border border-borde">
                            <table class="w-full min-w-[560px] border-collapse text-left text-sm">
                                <caption class="sr-only">Partidas de la línea base de costo</caption>
                                <thead>
                                    <tr class="border-b border-borde bg-fondo/70 text-xs font-semibold text-texto-secundario">
                                        <th scope="col" class="px-4 py-3">Descripción</th>
                                        <th scope="col" class="px-4 py-3">Actividad</th>
                                        <th scope="col" class="px-4 py-3">Categoría</th>
                                        <th scope="col" class="px-4 py-3 text-right">Monto</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($baseline->snapshot['lines'] ?? [] as $line)
                                        <tr class="border-b border-borde last:border-b-0">
                                            <th scope="row" class="px-4 py-3 font-semibold text-texto">{{ $line['description'] }}</th>
                                            <td class="px-4 py-3">{{ $activityNames[$line['activity_id']] ?? 'Actividad' }}</td>
                                            <td class="px-4 py-3">{{ $categoryLabels[$line['category']] ?? $line['category'] }}</td>
                                            <td class="px-4 py-3 text-right font-mono">{{ CharterData::formatBudget((int) $line['amount_cents']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            @endforeach
        @endif
    </div>
@endsection
