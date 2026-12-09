@extends('layouts.app')

@php
    $canCreate = auth()->user()->can('create', [\App\Models\Stakeholder::class, $project]);
    $statusSetting = $statuses[$project->status->value];
    $baseQuery = array_filter(['vista' => $view === 'matriz' ? 'matriz' : null, 'inactivos' => $showInactive ? 1 : null]);
    $toggleInactive = array_filter(['vista' => $baseQuery['vista'] ?? null, 'inactivos' => $showInactive ? null : 1]);
    $pill = 'inline-flex min-h-10 items-center gap-1.5 rounded-full border px-4 text-sm no-underline transition';
@endphp

@section('titulo', $project->name.' | Interesados')
@section('migas', 'Portafolio / '.$project->name.' / Interesados')
@section('encabezado', $project->name)

@section('acciones')
    <div class="flex flex-wrap items-center gap-2.5">
        <x-status-badge :setting="$statusSetting" />
        @if($canCreate)
            <button type="button" data-open-dialog="dlg-stakeholder-new"
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-5 text-sm font-semibold text-white shadow-xs transition hover:bg-primario-hover active:scale-[0.985]">
                <x-icon name="plus" size="size-4" />
                <span>Registrar interesado</span>
            </button>
        @endif
    </div>
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="stakeholders" />

        @unless($project->status->allowsWork())
            <div role="status" class="flex items-start gap-3 rounded-tarjeta border border-salud-ambar bg-salud-ambar-fondo p-4 text-sm text-salud-ambar">
                <x-icon name="lock" size="size-5" class="mt-0.5" />
                <p><strong>Proyecto {{ $statusSetting->label }}:</strong> el registro de interesados está en solo lectura.</p>
            </div>
        @endunless

        <section aria-labelledby="interesados-titulo" class="overflow-hidden rounded-tarjeta border border-borde bg-superficie shadow-2xs">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-borde bg-gradient-to-r from-primario-suave/55 via-superficie to-superficie p-5 sm:p-6">
                <div class="flex items-start gap-3.5">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-fase-inicio-fondo text-fase-inicio" aria-hidden="true">
                        <x-icon name="users" size="size-5" />
                    </span>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 id="interesados-titulo" class="text-xl font-bold text-texto">Registro de interesados</h2>
                            <span class="rounded-full bg-primario-suave px-2.5 py-0.5 font-mono text-xs font-semibold text-primario">
                                {{ $stakeholders->count() }}
                            </span>
                        </div>
                        <p class="mt-1 max-w-prose text-sm text-texto-secundario">
                            Personas y grupos que influyen en el proyecto o se ven afectados por él, con su nivel de poder e interés (dominio de desempeño Interesados, PMBOK 7).
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @include('projects.stakeholders.partials.view-switch')
                    <a href="{{ route('stakeholders.index', [$project, ...$toggleInactive]) }}"
                       class="{{ $pill }} {{ $showInactive ? 'border-primario bg-primario-suave font-semibold text-primario' : 'border-borde bg-superficie font-medium text-texto hover:border-primario/50 hover:bg-fondo' }}">
                        <x-icon :name="$showInactive ? 'eye-off' : 'eye'" size="size-4" />
                        <span>{{ $showInactive ? 'Ocultar inactivos' : 'Mostrar inactivos' }}</span>
                    </a>
                </div>
            </div>

            <div class="p-5 sm:p-6">
                @if($stakeholders->isEmpty())
                    <div class="rounded-tarjeta border border-dashed border-borde bg-fondo/40 p-8 text-center">
                        <x-icon name="users" size="size-8" class="mx-auto text-texto-secundario" />
                        <p class="mt-3 font-semibold text-texto">Todavía no hay interesados{{ $showInactive ? '' : ' activos' }}</p>
                        <p class="mt-1 text-sm text-texto-secundario">Registra al sponsor y a las personas clave para completar el entregable "Registro de interesados".</p>
                        @if($canCreate)
                            <button type="button" data-open-dialog="dlg-stakeholder-new"
                                    class="mt-4 inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-5 text-sm font-semibold text-white transition hover:bg-primario-hover">
                                <x-icon name="plus" size="size-4" />
                                <span>Registrar interesado</span>
                            </button>
                        @endif
                    </div>
                @elseif($view === 'matriz')
                    <x-stakeholder-matrix :project="$project" :stakeholders="$stakeholders" :show-inactive="$showInactive" />
                @else
                    @include('projects.stakeholders.partials.table')
                @endif
            </div>
        </section>
    </div>

    @include('projects.stakeholders.partials.dialogs', ['project' => $project, 'stakeholders' => $stakeholders])
@endsection
