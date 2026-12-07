@extends('layouts.app')

@php
    $editable = auth()->user()->can('manageRegisters', [\App\Models\ProjectPlan::class, $project]);
    $statusSetting = $statuses[$project->status->value];
    $action = 'inline-flex min-h-9 items-center rounded-full border border-borde bg-superficie px-2.5 text-xs font-medium text-texto no-underline hover:bg-fondo';
    $primary = 'inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-5 text-sm font-semibold text-white transition hover:bg-primario-hover';
@endphp

@section('titulo', $project->name.' | Equipo')
@section('migas', 'Portafolio / '.$project->name.' / Planificación / Equipo')
@section('encabezado', $project->name)

@section('acciones')
    <div class="flex flex-wrap items-center gap-2.5">
        <x-status-badge :setting="$statusSetting" />
        @if($editable)
            <button type="button" data-open-dialog="dlg-member-new" class="{{ $primary }}">
                <x-icon name="plus" size="size-4" /><span>Registrar miembro</span>
            </button>
        @endif
    </div>
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="planning" />
        <x-planning-nav :project="$project" active="team" />

        @unless($project->status->allowsWork())
            <div class="flex items-start gap-3 rounded-tarjeta border border-salud-ambar bg-salud-ambar-fondo p-4 text-sm text-salud-ambar">
                <x-icon name="lock" size="size-5" class="mt-0.5" />
                <p><strong>Proyecto {{ $statusSetting->label }}:</strong> el equipo está en solo lectura.</p>
            </div>
        @endunless

        <section aria-labelledby="equipo-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 id="equipo-titulo" class="text-xl font-bold text-texto">Equipo del proyecto</h2>
                    <p class="mt-1 max-w-prose text-sm text-texto-secundario">Datos del proyecto, no usuarios del sistema. La fecha de alta y de baja sirve para medir la rotación.</p>
                </div>
                <a href="{{ route('team.index', [$project, ...($includeLeft ? [] : ['bajas' => 1])]) }}"
                   class="inline-flex min-h-11 items-center gap-1.5 rounded-full border px-4 text-sm no-underline transition {{ $includeLeft ? 'border-primario bg-primario-suave font-semibold text-primario' : 'border-borde bg-superficie font-medium text-texto hover:bg-fondo' }}">
                    <x-icon :name="$includeLeft ? 'eye-off' : 'eye'" size="size-4" />
                    <span>{{ $includeLeft ? 'Ocultar bajas' : 'Mostrar bajas' }}</span>
                </a>
            </div>

            @if($members->isEmpty())
                <div class="mt-6 rounded-tarjeta border border-dashed border-borde bg-fondo/40 p-8 text-center">
                    <x-icon name="users" size="size-8" class="mx-auto text-texto-secundario" />
                    <p class="mt-3 font-semibold text-texto">Todavía no hay miembros en el equipo</p>
                    <p class="mt-1 text-sm text-texto-secundario">Regístralos para armar la matriz RACI y asignar responsables de riesgos y comunicaciones.</p>
                    @if($editable)
                        <button type="button" data-open-dialog="dlg-member-new" class="mt-4 {{ $primary }}">
                            <x-icon name="plus" size="size-4" /><span>Registrar miembro</span>
                        </button>
                    @endif
                </div>
            @else
                <div class="table-region mt-6 overflow-hidden rounded-tarjeta border border-borde">
                    <table class="w-full min-w-[760px] border-collapse text-left text-sm">
                        <caption class="sr-only">Miembros del equipo de {{ $project->name }}</caption>
                        <thead>
                            <tr class="border-b border-borde bg-fondo/70 text-xs font-semibold text-texto-secundario">
                                <th scope="col" class="px-4 py-3">Nombre</th>
                                <th scope="col" class="px-4 py-3">Rol</th>
                                <th scope="col" class="px-4 py-3 text-right">Dedicación</th>
                                <th scope="col" class="px-4 py-3">Alta</th>
                                <th scope="col" class="px-4 py-3">Estado</th>
                                @if($editable)
                                    <th scope="col" class="px-4 py-3 text-right"><span class="sr-only">Acciones</span></th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($members as $member)
                                <tr class="border-b border-borde align-top last:border-b-0 {{ $member->hasLeft() ? 'bg-fondo/50 text-texto-secundario' : '' }}">
                                    <th scope="row" class="px-4 py-3 font-semibold text-texto">
                                        {{ $member->name }}
                                        @if($member->email)<span class="block text-xs font-normal text-texto-secundario">{{ $member->email }}</span>@endif
                                    </th>
                                    <td class="px-4 py-3">{{ $member->role }}</td>
                                    <td class="px-4 py-3 text-right font-mono">{{ $member->allocation }} %</td>
                                    <td class="px-4 py-3 font-mono"><time datetime="{{ $member->joined_on->toDateString() }}">{{ $member->joined_on->format('d/m/Y') }}</time></td>
                                    <td class="px-4 py-3">
                                        @if($member->hasLeft())
                                            <span class="inline-flex items-center gap-1"><x-icon name="pause" size="size-4" /><span>Baja</span></span>
                                            <span class="block text-xs">desde <time datetime="{{ $member->left_on->toDateString() }}">{{ $member->left_on->format('d/m/Y') }}</time></span>
                                        @else
                                            <span class="inline-flex items-center gap-1 text-salud-verde"><x-icon name="check-circle" size="size-4" /><span>Activo</span></span>
                                        @endif
                                    </td>
                                    @if($editable)
                                        <td class="px-4 py-3 text-right">
                                            <a href="{{ route('team.index', [$project, 'miembro' => (string) $member->getKey(), ...($includeLeft ? ['bajas' => 1] : [])]) }}" class="{{ $action }}">
                                                Editar<span class="sr-only"> a {{ $member->name }}</span>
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
        @include('projects.planning.team.partials.member-dialog', ['mode' => 'new', 'member' => null, 'dialogId' => 'dlg-member-new', 'open' => false])
        @if($editing !== null)
            @include('projects.planning.team.partials.member-dialog', ['mode' => 'edit', 'member' => $editing, 'dialogId' => 'dlg-member-edit', 'open' => true])
        @endif
    @endif
@endsection
