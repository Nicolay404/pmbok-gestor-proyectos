@extends('layouts.app')

@php
    $editable = auth()->user()->can('manageRegisters', [\App\Models\ProjectPlan::class, $project]);
    $statusSetting = $statuses[$project->status->value];
    $action = 'inline-flex min-h-9 items-center rounded-full border border-borde bg-superficie px-2.5 text-xs font-medium text-texto no-underline hover:bg-fondo';
    $primary = 'inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-5 text-sm font-semibold text-white transition hover:bg-primario-hover';
@endphp

@section('titulo', $project->name.' | Calidad')
@section('migas', 'Portafolio / '.$project->name.' / Planificación / Calidad')
@section('encabezado', $project->name)

@section('acciones')
    <div class="flex flex-wrap items-center gap-2.5">
        <x-status-badge :setting="$statusSetting" />
        @if($editable)
            <button type="button" data-open-dialog="dlg-criterion-new" class="{{ $primary }}">
                <x-icon name="plus" size="size-4" /><span>Añadir criterio</span>
            </button>
        @endif
    </div>
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="planning" />
        <x-planning-nav :project="$project" active="quality" />

        @unless($project->status->allowsWork())
            <div class="flex items-start gap-3 rounded-tarjeta border border-salud-ambar bg-salud-ambar-fondo p-4 text-sm text-salud-ambar">
                <x-icon name="lock" size="size-5" class="mt-0.5" />
                <p><strong>Proyecto {{ $statusSetting->label }}:</strong> los criterios están en solo lectura.</p>
            </div>
        @endunless

        <section aria-labelledby="calidad-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <h2 id="calidad-titulo" class="text-xl font-bold text-texto">Criterios de calidad y de aceptación</h2>
            <p class="mt-1 max-w-prose text-sm text-texto-secundario">Con qué criterios se aceptarán los entregables, qué se medirá y cómo se verificará.</p>

            @if($criteria->isEmpty())
                <div class="mt-6 rounded-tarjeta border border-dashed border-borde bg-fondo/40 p-8 text-center">
                    <x-icon name="shield" size="size-8" class="mx-auto text-texto-secundario" />
                    <p class="mt-3 font-semibold text-texto">Todavía no hay criterios</p>
                    <p class="mt-1 text-sm text-texto-secundario">Define cuándo se considerará aceptable el trabajo: por paquete de trabajo o para el proyecto en general.</p>
                    @if($editable)
                        <button type="button" data-open-dialog="dlg-criterion-new" class="mt-4 {{ $primary }}">
                            <x-icon name="plus" size="size-4" /><span>Añadir criterio</span>
                        </button>
                    @endif
                </div>
            @else
                <div class="table-region mt-6 overflow-hidden rounded-tarjeta border border-borde">
                    <table class="w-full min-w-[820px] border-collapse text-left text-sm">
                        <caption class="sr-only">Criterios de calidad y de aceptación de {{ $project->name }}</caption>
                        <thead>
                            <tr class="border-b border-borde bg-fondo/70 text-xs font-semibold text-texto-secundario">
                                <th scope="col" class="px-4 py-3">Criterio</th>
                                <th scope="col" class="px-4 py-3">Aplica a</th>
                                <th scope="col" class="px-4 py-3">Métrica u objetivo</th>
                                <th scope="col" class="px-4 py-3">Cómo se verifica</th>
                                @if($editable)
                                    <th scope="col" class="px-4 py-3 text-right"><span class="sr-only">Acciones</span></th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($criteria as $criterion)
                                <tr class="border-b border-borde align-top last:border-b-0">
                                    <th scope="row" class="px-4 py-3 font-semibold text-texto">{{ $criterion->description }}</th>
                                    <td class="px-4 py-3">{{ $criterion->scope_item_id !== null ? ($scopeLabels[$criterion->scope_item_id] ?? 'Elemento eliminado') : 'Proyecto en general' }}</td>
                                    <td class="px-4 py-3">{{ $criterion->metric }}</td>
                                    <td class="px-4 py-3">{{ $criterion->verification_method }}</td>
                                    @if($editable)
                                        <td class="px-4 py-3 text-right">
                                            <a href="{{ route('quality.index', [$project, 'criterio' => (string) $criterion->getKey()]) }}" class="{{ $action }}">
                                                Editar o eliminar<span class="sr-only"> el criterio {{ $criterion->description }}</span>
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
    </div>

    @if($editable)
        @include('projects.planning.quality.partials.criterion-dialog', ['mode' => 'new', 'criterion' => null, 'dialogId' => 'dlg-criterion-new', 'open' => false])
        @if($editing !== null)
            @include('projects.planning.quality.partials.criterion-dialog', ['mode' => 'edit', 'criterion' => $editing, 'dialogId' => 'dlg-criterion-edit', 'open' => true])
        @endif
    @endif
@endsection
