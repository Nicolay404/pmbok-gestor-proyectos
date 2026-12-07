@extends('layouts.app')

@php
    $editable = auth()->user()->can('manageRegisters', [\App\Models\ProjectPlan::class, $project]);
    $statusSetting = $statuses[$project->status->value];
    $action = 'inline-flex min-h-9 items-center rounded-full border border-borde bg-superficie px-2.5 text-xs font-medium text-texto no-underline hover:bg-fondo';
    $primary = 'inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-5 text-sm font-semibold text-white transition hover:bg-primario-hover';
@endphp

@section('titulo', $project->name.' | Riesgos')
@section('migas', 'Portafolio / '.$project->name.' / Planificación / Riesgos')
@section('encabezado', $project->name)

@section('acciones')
    <div class="flex flex-wrap items-center gap-2.5">
        <x-status-badge :setting="$statusSetting" />
        @if($editable)
            <button type="button" data-open-dialog="dlg-risk-new" class="{{ $primary }}">
                <x-icon name="plus" size="size-4" /><span>Registrar riesgo</span>
            </button>
        @endif
    </div>
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="planning" />
        <x-planning-nav :project="$project" active="risks" />

        @unless($project->status->allowsWork())
            <div class="flex items-start gap-3 rounded-tarjeta border border-salud-ambar bg-salud-ambar-fondo p-4 text-sm text-salud-ambar">
                <x-icon name="lock" size="size-5" class="mt-0.5" />
                <p><strong>Proyecto {{ $statusSetting->label }}:</strong> el registro de riesgos está en solo lectura.</p>
            </div>
        @endunless

        <section aria-labelledby="riesgos-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <h2 id="riesgos-titulo" class="text-xl font-bold text-texto">Registro de riesgos</h2>
            <p class="mt-1 max-w-prose text-sm text-texto-secundario">
                Severidad = probabilidad por impacto (1 a 25): bajo de 1 a 4, medio de 5 a 12 y alto de 15 a 25. Del más severo al menos severo.
            </p>

            @if($risks->isEmpty())
                <div class="mt-6 rounded-tarjeta border border-dashed border-borde bg-fondo/40 p-8 text-center">
                    <x-icon name="alert-triangle" size="size-8" class="mx-auto text-texto-secundario" />
                    <p class="mt-3 font-semibold text-texto">Todavía no hay riesgos registrados</p>
                    <p class="mt-1 text-sm text-texto-secundario">Identifica lo que podría salir mal, su probabilidad e impacto, y cómo responderás.</p>
                    @if($editable)
                        <button type="button" data-open-dialog="dlg-risk-new" class="mt-4 {{ $primary }}">
                            <x-icon name="plus" size="size-4" /><span>Registrar riesgo</span>
                        </button>
                    @endif
                </div>
            @else
                <div class="table-region mt-6 overflow-hidden rounded-tarjeta border border-borde">
                    <table class="w-full min-w-[900px] border-collapse text-left text-sm">
                        <caption class="sr-only">Riesgos del proyecto {{ $project->name }}, ordenados por severidad</caption>
                        <thead>
                            <tr class="border-b border-borde bg-fondo/70 text-xs font-semibold text-texto-secundario">
                                <th scope="col" class="px-4 py-3">Riesgo</th>
                                <th scope="col" class="px-4 py-3">Categoría</th>
                                <th scope="col" class="px-4 py-3 text-center">P</th>
                                <th scope="col" class="px-4 py-3 text-center">I</th>
                                <th scope="col" class="px-4 py-3">Severidad</th>
                                <th scope="col" class="px-4 py-3">Respuesta</th>
                                <th scope="col" class="px-4 py-3">Responsable</th>
                                @if($editable)
                                    <th scope="col" class="px-4 py-3 text-right"><span class="sr-only">Acciones</span></th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($risks as $risk)
                                <tr class="border-b border-borde align-top last:border-b-0">
                                    <th scope="row" class="px-4 py-3 font-semibold text-texto">{{ $risk->description }}</th>
                                    <td class="px-4 py-3">{{ $risk->category_name }}</td>
                                    <td class="px-4 py-3 text-center font-mono">{{ $risk->probability }}</td>
                                    <td class="px-4 py-3 text-center font-mono">{{ $risk->impact }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $risk->level->classes() }}">
                                            <x-icon :name="$risk->level->icon()" size="size-3.5" />
                                            <span>{{ $risk->level->label() }}</span>
                                            <span class="font-mono">{{ $risk->severity }}</span>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="font-medium">{{ $risk->response_strategy->label() }}</span>
                                        <span class="block text-xs text-texto-secundario">{{ $risk->response_plan }}</span>
                                    </td>
                                    <td class="px-4 py-3">
                                        {{ $risk->owner['name'] }}
                                        <span class="block text-xs text-texto-secundario">{{ \App\Enums\OwnerType::tryFrom($risk->owner['type'])?->label() }}</span>
                                    </td>
                                    @if($editable)
                                        <td class="px-4 py-3 text-right">
                                            <a href="{{ route('risks.index', [$project, 'riesgo' => (string) $risk->getKey()]) }}" class="{{ $action }}">
                                                Editar o eliminar<span class="sr-only"> el riesgo {{ $risk->description }}</span>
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
        @include('projects.planning.risks.partials.risk-dialog', ['mode' => 'new', 'risk' => null, 'dialogId' => 'dlg-risk-new', 'open' => false])
        @if($editing !== null)
            @include('projects.planning.risks.partials.risk-dialog', ['mode' => 'edit', 'risk' => $editing, 'dialogId' => 'dlg-risk-edit', 'open' => true])
        @endif
    @endif
@endsection
