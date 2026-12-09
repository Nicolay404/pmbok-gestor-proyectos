@extends('layouts.app')

@php
    $canEdit = auth()->user()->can('edit', [\App\Models\ProjectCharter::class, $project]);
    $statusSetting = $statuses[$project->status->value];
    $approved = $charter?->isApproved() ?? false;
    $editable = $canEdit && ! $approved;
    $missing = $charter?->missingFields() ?? array_values(\App\Models\ProjectCharter::REQUIRED_FIELDS);
@endphp

@section('titulo', $project->name.' | Acta de constitución')
@section('migas', 'Portafolio / '.$project->name.' / Acta de constitución')
@section('encabezado', $project->name)

@section('acciones')
    <div class="flex flex-wrap items-center gap-2.5">
        <x-status-badge :setting="$statusSetting" />
        @if($canEdit && $charter !== null && ! $approved)
            <button type="button" data-open-dialog="dlg-charter-decision"
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-5 text-sm font-semibold text-white shadow-xs transition hover:bg-primario-hover active:scale-[0.985]">
                <x-icon name="check-circle" size="size-4" />
                <span>Registrar decisión del sponsor</span>
            </button>
        @endif
        @if($canEdit && $approved)
            <button type="button" data-open-dialog="dlg-charter-reopen"
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-full border border-borde bg-superficie px-4 text-sm font-medium text-texto transition hover:border-primario hover:bg-primario-suave/50">
                <x-icon name="lock" size="size-4" />
                <span>Reabrir el acta</span>
            </button>
        @endif
    </div>
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="charter" />

        @unless($project->status->allowsWork())
            <div role="status" class="flex items-start gap-3 rounded-tarjeta border border-salud-ambar bg-salud-ambar-fondo p-4 text-sm text-salud-ambar">
                <x-icon name="lock" size="size-5" class="mt-0.5" />
                <p><strong>Proyecto {{ $statusSetting->label }}:</strong> el acta está en solo lectura.</p>
            </div>
        @endunless

        <section aria-labelledby="acta-titulo" class="overflow-hidden rounded-tarjeta border border-borde bg-superficie shadow-2xs">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-borde bg-gradient-to-r from-primario-suave/55 via-superficie to-superficie p-5 sm:p-6">
                <div class="flex items-start gap-3.5">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-fase-inicio-fondo text-fase-inicio" aria-hidden="true">
                        <x-icon name="file-text" size="size-5" />
                    </span>
                    <div>
                        <h2 id="acta-titulo" class="text-xl font-bold text-texto">Acta de constitución</h2>
                        <p class="mt-1 max-w-prose text-sm text-texto-secundario">
                            Autoriza formalmente el proyecto: objetivo, justificación, alcance de alto nivel, presupuesto y fechas preliminares, sponsor, supuestos y restricciones.
                        </p>
                    </div>
                </div>
                @if($charter !== null)
                    @if($approved)
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-salud-verde bg-salud-verde-fondo px-3.5 py-1 text-sm font-semibold text-salud-verde">
                            <x-icon name="check-circle" size="size-4" /><span>Aprobada</span>
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-borde bg-superficie px-3.5 py-1 text-sm font-semibold text-texto">
                            <x-icon name="file-text" size="size-4" /><span>Borrador</span>
                        </span>
                    @endif
                @endif
            </div>

            <div class="p-5 sm:p-6">
                @if($charter === null && ! $canEdit)
                    <div class="rounded-tarjeta border border-dashed border-borde bg-fondo/40 p-8 text-center">
                        <x-icon name="file-text" size="size-8" class="mx-auto text-texto-secundario" />
                        <p class="mt-3 font-semibold text-texto">Este proyecto todavía no tiene acta de constitución</p>
                    </div>
                @else
                    @if($charter === null)
                        <div class="rounded-tarjeta border border-dashed border-primario bg-primario-suave/40 p-5">
                            <p class="font-semibold text-texto">Redactar el acta</p>
                            <p class="mt-1 text-sm text-texto-secundario">Puedes guardarla por partes. Te proponemos las fechas planificadas del proyecto.</p>
                        </div>
                    @endif

                    @if($editable && $missing !== [])
                        <div role="status" class="mt-5 flex items-start gap-2.5 rounded-tarjeta border border-borde bg-fondo/40 p-4 text-sm">
                            <x-icon name="clock" size="size-5" class="mt-0.5 text-primario" />
                            <div>
                                <p class="font-semibold text-texto">Para registrar la decisión del sponsor falta:</p>
                                <p class="mt-1 text-texto-secundario">{{ implode(', ', $missing) }}.</p>
                            </div>
                        </div>
                    @endif

                    @if($editable)
                        @include('projects.charter.partials.form')
                    @else
                        @include('projects.charter.partials.summary')
                    @endif
                @endif
            </div>
        </section>

        @if($charter !== null)
            @include('projects.charter.partials.history')
        @endif
    </div>

    @if($canEdit && $charter !== null && ! $approved)
        @include('projects.charter.partials.decision-dialog')
    @endif
    @if($canEdit && $approved)
        @include('projects.charter.partials.reopen-dialog')
    @endif
@endsection
