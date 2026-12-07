@extends('layouts.app')

@php
    $editable = auth()->user()->can('manageRegisters', [\App\Models\ProjectPlan::class, $project]);
    $statusSetting = $statuses[$project->status->value];
    $action = 'inline-flex min-h-9 items-center rounded-full border border-borde bg-superficie px-2.5 text-xs font-medium text-texto no-underline hover:bg-fondo';
    $primary = 'inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-5 text-sm font-semibold text-white transition hover:bg-primario-hover';
    $hasAudience = $activeStakeholders->isNotEmpty();
@endphp

@section('titulo', $project->name.' | Comunicaciones')
@section('migas', 'Portafolio / '.$project->name.' / Planificación / Comunicaciones')
@section('encabezado', $project->name)

@section('acciones')
    <div class="flex flex-wrap items-center gap-2.5">
        <x-status-badge :setting="$statusSetting" />
        @if($editable && $hasAudience)
            <button type="button" data-open-dialog="dlg-communication-new" class="{{ $primary }}">
                <x-icon name="plus" size="size-4" /><span>Añadir comunicación</span>
            </button>
        @endif
    </div>
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="planning" />
        <x-planning-nav :project="$project" active="communications" />

        @unless($project->status->allowsWork())
            <div class="flex items-start gap-3 rounded-tarjeta border border-salud-ambar bg-salud-ambar-fondo p-4 text-sm text-salud-ambar">
                <x-icon name="lock" size="size-5" class="mt-0.5" />
                <p><strong>Proyecto {{ $statusSetting->label }}:</strong> el plan de comunicaciones está en solo lectura.</p>
            </div>
        @endunless

        <section aria-labelledby="comunicaciones-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <h2 id="comunicaciones-titulo" class="text-xl font-bold text-texto">Plan de comunicaciones</h2>
            <p class="mt-1 max-w-prose text-sm text-texto-secundario">Qué se comunica, a quién, con qué frecuencia, por qué medio y quién es responsable.</p>

            @if(! $hasAudience && $communications->isEmpty())
                <div class="mt-6 rounded-tarjeta border border-dashed border-borde bg-fondo/40 p-8 text-center">
                    <x-icon name="users" size="size-8" class="mx-auto text-texto-secundario" />
                    <p class="mt-3 font-semibold text-texto">Todavía no hay comunicaciones</p>
                    <p class="mt-1 text-sm text-texto-secundario">Registra primero a los interesados: cada comunicación se dirige a ellos.</p>
                    <a href="{{ route('stakeholders.index', $project) }}" class="mt-4 inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto no-underline hover:bg-fondo">Ir a los interesados</a>
                </div>
            @elseif($communications->isEmpty())
                <div class="mt-6 rounded-tarjeta border border-dashed border-borde bg-fondo/40 p-8 text-center">
                    <x-icon name="mail" size="size-8" class="mx-auto text-texto-secundario" />
                    <p class="mt-3 font-semibold text-texto">Todavía no hay comunicaciones</p>
                    <p class="mt-1 text-sm text-texto-secundario">Define qué información necesita cada interesado y cada cuánto.</p>
                    @if($editable)
                        <button type="button" data-open-dialog="dlg-communication-new" class="mt-4 {{ $primary }}">
                            <x-icon name="plus" size="size-4" /><span>Añadir comunicación</span>
                        </button>
                    @endif
                </div>
            @else
                <div class="table-region mt-6 overflow-hidden rounded-tarjeta border border-borde">
                    <table class="w-full min-w-[820px] border-collapse text-left text-sm">
                        <caption class="sr-only">Comunicaciones del proyecto {{ $project->name }}</caption>
                        <thead>
                            <tr class="border-b border-borde bg-fondo/70 text-xs font-semibold text-texto-secundario">
                                <th scope="col" class="px-4 py-3">Información</th>
                                <th scope="col" class="px-4 py-3">Destinatarios</th>
                                <th scope="col" class="px-4 py-3">Frecuencia</th>
                                <th scope="col" class="px-4 py-3">Medio</th>
                                <th scope="col" class="px-4 py-3">Responsable</th>
                                @if($editable)
                                    <th scope="col" class="px-4 py-3 text-right"><span class="sr-only">Acciones</span></th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($communications as $communication)
                                <tr class="border-b border-borde align-top last:border-b-0">
                                    <th scope="row" class="px-4 py-3 font-semibold text-texto">{{ $communication->information }}</th>
                                    <td class="px-4 py-3">
                                        <ul class="space-y-0.5">
                                            @foreach ($communication->stakeholder_ids as $stakeholderId)
                                                @php($stakeholder = $stakeholderNames[$stakeholderId] ?? null)
                                                <li>{{ $stakeholder?->name ?? 'Interesado eliminado' }}@if($stakeholder !== null && ! $stakeholder->isActive()) <span class="text-xs text-texto-secundario">(inactivo)</span>@endif</li>
                                            @endforeach
                                        </ul>
                                    </td>
                                    <td class="px-4 py-3">{{ $communication->frequency->label() }}</td>
                                    <td class="px-4 py-3">{{ $communication->medium->label() }}</td>
                                    <td class="px-4 py-3">
                                        {{ $communication->owner['name'] }}
                                        <span class="block text-xs text-texto-secundario">{{ \App\Enums\OwnerType::tryFrom($communication->owner['type'])?->label() }}</span>
                                    </td>
                                    @if($editable)
                                        <td class="px-4 py-3 text-right">
                                            <a href="{{ route('communications.index', [$project, 'comunicacion' => (string) $communication->getKey()]) }}" class="{{ $action }}">
                                                Editar o eliminar<span class="sr-only"> la comunicación {{ $communication->information }}</span>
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

    @if($editable && ($hasAudience || $editing !== null))
        @include('projects.planning.communications.partials.communication-dialog', ['mode' => 'new', 'communication' => null, 'dialogId' => 'dlg-communication-new', 'open' => false])
        @if($editing !== null)
            @include('projects.planning.communications.partials.communication-dialog', ['mode' => 'edit', 'communication' => $editing, 'dialogId' => 'dlg-communication-edit', 'open' => true])
        @endif
    @endif
@endsection
