@extends('layouts.app')

@php
    use App\Data\CharterData;

    $canEdit = auth()->user()->can('editBaselines', [\App\Models\ProjectPlan::class, $project]);
    $statusSetting = $statuses[$project->status->value];
    $frozen = $plan !== null && ! $plan->isOpen();
    $editable = $canEdit && ! $frozen;
    $version = $plan?->version ?? 0;
    $hasActivities = $activities !== [];
    $categoryLabels = collect($categories)->mapWithKeys(fn ($category) => [$category->value => $category->label()])->all();
    $money = fn (int $cents): string => CharterData::formatBudget($cents);
    $difference = $summary->difference();
    $percent = $summary->differencePercent();
    $action = 'inline-flex min-h-9 items-center rounded-full border border-borde bg-superficie px-2.5 text-xs font-medium text-texto no-underline hover:bg-fondo';
    $primary = 'inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-5 text-sm font-semibold text-white transition hover:bg-primario-hover';
@endphp

@section('titulo', $project->name.' | Presupuesto')
@section('migas', 'Portafolio / '.$project->name.' / Planificación / Presupuesto')
@section('encabezado', $project->name)

@section('acciones')
    <div class="flex flex-wrap items-center gap-2.5">
        <x-status-badge :setting="$statusSetting" />
        @if($editable && $hasActivities)
            <button type="button" data-open-dialog="dlg-line-new" class="{{ $primary }}">
                <x-icon name="plus" size="size-4" /><span>Añadir partida</span>
            </button>
        @endif
    </div>
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="planning" />
        <x-planning-nav :project="$project" active="budget" />

        @unless($project->status->allowsWork())
            <div class="flex items-start gap-3 rounded-tarjeta border border-salud-ambar bg-salud-ambar-fondo p-4 text-sm text-salud-ambar">
                <x-icon name="lock" size="size-5" class="mt-0.5" />
                <p><strong>Proyecto {{ $statusSetting->label }}:</strong> el presupuesto está en solo lectura.</p>
            </div>
        @endunless

        @if($frozen)
            <div class="flex items-start gap-3 rounded-tarjeta border border-primario bg-primario-suave/40 p-4 text-sm text-texto">
                <x-icon name="lock" size="size-5" class="mt-0.5 text-primario" />
                <p><strong>Línea base de costo {{ $plan->status->label() }}:</strong> los cambios se tramitan como solicitud de cambio.</p>
            </div>
        @endif

        <section aria-labelledby="presupuesto-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <h2 id="presupuesto-titulo" class="text-xl font-bold text-texto">Presupuesto por partidas</h2>
            <p class="mt-1 max-w-prose text-sm text-texto-secundario">Cada partida se asigna a una actividad del cronograma. Importes en dólares.</p>

            @if(! $hasActivities)
                <div class="mt-6 rounded-tarjeta border border-dashed border-borde bg-fondo/40 p-8 text-center">
                    <x-icon name="calendar" size="size-8" class="mx-auto text-texto-secundario" />
                    <p class="mt-3 font-semibold text-texto">Todavía no hay actividades</p>
                    <p class="mt-1 text-sm text-texto-secundario">Antes de registrar partidas crea primero las actividades del cronograma, porque cada partida se asigna a una.</p>
                    <a href="{{ route('schedule.index', $project) }}" class="mt-4 {{ $action }} min-h-11 px-4">Ir al cronograma</a>
                </div>
            @elseif($lines === [])
                <p class="mt-6 rounded-tarjeta border border-dashed border-borde bg-fondo/40 p-8 text-center text-sm text-texto-secundario">
                    Todavía no hay partidas. Registra los costos previstos de cada actividad: personal, software, equipos, servicios y otros.
                </p>
            @else
                <div class="table-region mt-6 overflow-hidden rounded-tarjeta border border-borde">
                    <table class="w-full min-w-[720px] border-collapse text-left text-sm">
                        <caption class="sr-only">Partidas del presupuesto de {{ $project->name }}</caption>
                        <thead>
                            <tr class="border-b border-borde bg-fondo/70 text-xs font-semibold text-texto-secundario">
                                <th scope="col" class="px-4 py-3">Descripción</th>
                                <th scope="col" class="px-4 py-3">Actividad</th>
                                <th scope="col" class="px-4 py-3">Categoría</th>
                                <th scope="col" class="px-4 py-3 text-right">Monto</th>
                                @if($editable)
                                    <th scope="col" class="px-4 py-3 text-right"><span class="sr-only">Acciones</span></th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($lines as $line)
                                <tr class="border-b border-borde align-top last:border-b-0">
                                    <th scope="row" class="px-4 py-3 font-semibold text-texto">{{ $line['description'] }}</th>
                                    <td class="px-4 py-3">{{ $activities[$line['activity_id']] ?? 'Actividad eliminada' }}</td>
                                    <td class="px-4 py-3">{{ $categoryLabels[$line['category']] ?? $line['category'] }}</td>
                                    <td class="px-4 py-3 text-right font-mono">{{ $money((int) $line['amount_cents']) }}</td>
                                    @if($editable)
                                        <td class="px-4 py-3 text-right">
                                            <a href="{{ route('budget.index', [$project, 'partida' => $line['id']]) }}" class="{{ $action }}">
                                                Editar o eliminar<span class="sr-only"> {{ $line['description'] }}</span>
                                            </a>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @if($lines !== [])
            <section aria-labelledby="totales-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
                <h2 id="totales-titulo" class="text-xl font-bold text-texto">Totales</h2>

                <p class="mt-3 text-sm text-texto-secundario">Presupuesto total</p>
                <p class="font-mono text-3xl font-bold text-texto">{{ $money($summary->total()) }}</p>

                <div class="mt-5 grid gap-6 sm:grid-cols-2">
                    <div>
                        <h3 class="text-sm font-semibold text-texto">Por categoría</h3>
                        <dl class="mt-2 space-y-1.5 text-sm">
                            @foreach ($summary->byCategory() as $category => $cents)
                                <div class="flex items-center justify-between gap-3 border-b border-borde/60 pb-1.5">
                                    <dt class="text-texto-secundario">{{ $categoryLabels[$category] ?? $category }}</dt>
                                    <dd class="font-mono text-texto">{{ $money($cents) }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold text-texto">Por actividad</h3>
                        <dl class="mt-2 space-y-1.5 text-sm">
                            @foreach ($summary->byActivity() as $activityId => $cents)
                                <div class="flex items-center justify-between gap-3 border-b border-borde/60 pb-1.5">
                                    <dt class="text-texto-secundario">{{ $activities[$activityId] ?? 'Actividad eliminada' }}</dt>
                                    <dd class="font-mono text-texto">{{ $money($cents) }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                </div>

                <div class="mt-6 rounded-tarjeta border p-4 text-sm {{ $summary->exceedsPreliminary() ? 'border-salud-ambar bg-salud-ambar-fondo text-salud-ambar' : 'border-borde bg-fondo/40 text-texto' }}">
                    @if($difference === null)
                        <p class="flex items-center gap-2"><x-icon name="alert-triangle" size="size-4" /><span>El acta de constitución no tiene presupuesto preliminar para comparar.</span></p>
                    @elseif($summary->exceedsPreliminary())
                        <p class="flex flex-wrap items-center gap-2">
                            <x-icon name="alert-triangle" size="size-4" />
                            <span><strong>Supera el presupuesto preliminar del acta</strong> ({{ $money($summary->preliminary()) }}) por {{ $money($difference) }}@if($percent !== null) ({{ number_format($percent, 2, ',', '.') }} %)@endif. Es un aviso: puedes seguir guardando.</span>
                        </p>
                    @else
                        <p class="flex items-center gap-2">
                            <x-icon name="check-circle" size="size-4" />
                            <span>Dentro del presupuesto preliminar del acta ({{ $money($summary->preliminary()) }}): quedan {{ $money(abs($difference)) }} disponibles.</span>
                        </p>
                    @endif
                </div>
            </section>
        @endif
    </div>

    @if($editable && $hasActivities)
        @include('projects.planning.budget.partials.line-dialog', ['mode' => 'new', 'line' => null, 'dialogId' => 'dlg-line-new', 'open' => false])
        @if($editing !== null)
            @include('projects.planning.budget.partials.line-dialog', ['mode' => 'edit', 'line' => $editing, 'dialogId' => 'dlg-line-edit', 'open' => true])
        @endif
    @endif
@endsection
