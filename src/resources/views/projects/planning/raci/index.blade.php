@extends('layouts.app')

@php
    $editable = auth()->user()->can('manageRegisters', [\App\Models\ProjectPlan::class, $project]);
    $statusSetting = $statuses[$project->status->value];
    $members = $matrix['members'];
    $rows = $matrix['rows'];
    $roles = \App\Enums\RaciRole::cases();
@endphp

@section('titulo', $project->name.' | Matriz RACI')
@section('migas', 'Portafolio / '.$project->name.' / Planificación / Matriz RACI')
@section('encabezado', $project->name)

@section('acciones')
    <div class="flex flex-wrap items-center gap-2.5">
        <x-status-badge :setting="$statusSetting" />
    </div>
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="planning" />
        <x-planning-nav :project="$project" active="raci" />

        @unless($project->status->allowsWork())
            <div class="flex items-start gap-3 rounded-tarjeta border border-salud-ambar bg-salud-ambar-fondo p-4 text-sm text-salud-ambar">
                <x-icon name="lock" size="size-5" class="mt-0.5" />
                <p><strong>Proyecto {{ $statusSetting->label }}:</strong> la matriz está en solo lectura.</p>
            </div>
        @endunless

        <section aria-labelledby="raci-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <h2 id="raci-titulo" class="text-xl font-bold text-texto">Matriz de responsabilidades (RACI)</h2>
            <p class="mt-1 max-w-prose text-sm text-texto-secundario">Una fila por paquete de trabajo y elemento de backlog. Cada fila necesita exactamente una A y al menos una R.</p>

            <dl class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm text-texto-secundario">
                @foreach ($roles as $role)
                    <div class="flex gap-1.5"><dt class="font-mono font-semibold text-texto">{{ $role->value }}</dt><dd>{{ $role->label() }}</dd></div>
                @endforeach
            </dl>

            @if($members === [])
                <div class="mt-6 rounded-tarjeta border border-dashed border-borde bg-fondo/40 p-8 text-center">
                    <x-icon name="users" size="size-8" class="mx-auto text-texto-secundario" />
                    <p class="mt-3 font-semibold text-texto">Registra primero a los miembros del equipo</p>
                    <a href="{{ route('team.index', $project) }}" class="mt-4 inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto no-underline hover:bg-fondo">Ir al equipo</a>
                </div>
            @elseif($rows === [])
                <div class="mt-6 rounded-tarjeta border border-dashed border-borde bg-fondo/40 p-8 text-center">
                    <x-icon name="folder" size="size-8" class="mx-auto text-texto-secundario" />
                    <p class="mt-3 font-semibold text-texto">Define primero el alcance</p>
                    <p class="mt-1 text-sm text-texto-secundario">La matriz tiene una fila por cada paquete de trabajo de la EDT y cada elemento del backlog.</p>
                    <a href="{{ route('scope.index', $project) }}" class="mt-4 inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto no-underline hover:bg-fondo">Ir al alcance</a>
                </div>
            @else
                <p class="mt-4 flex items-center gap-2 text-sm font-semibold {{ $matrix['complete'] ? 'text-salud-verde' : 'text-texto' }}">
                    <x-icon :name="$matrix['complete'] ? 'check-circle' : 'alert-triangle'" size="size-4" />
                    <span>{{ $matrix['complete'] ? 'Matriz completa' : $matrix['incomplete'].' '.($matrix['incomplete'] === 1 ? 'fila incompleta' : 'filas incompletas') }}</span>
                </p>

                <form method="POST" action="{{ route('raci.update', $project) }}" class="mt-3">
                    @csrf
                    @method('PUT')
                    <div role="region" tabindex="0" aria-label="Matriz RACI, desplazable" class="max-h-[70vh] overflow-auto rounded-tarjeta border border-borde">
                        <table class="w-full min-w-[640px] border-separate border-spacing-0 text-left text-sm">
                            <caption class="sr-only">Matriz RACI de {{ $project->name }}</caption>
                            <thead>
                                <tr>
                                    <th scope="col" class="sticky left-0 top-0 z-30 min-w-56 border-b border-borde bg-fondo px-4 py-3 text-xs font-semibold text-texto-secundario">Elemento de alcance</th>
                                    @foreach ($members as $member)
                                        <th scope="col" class="sticky top-0 z-20 border-b border-borde bg-fondo px-3 py-3 text-center text-xs font-semibold text-texto-secundario">
                                            {{ $member['name'] }}
                                            @if($member['left'])<span class="block font-normal">Baja</span>@endif
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    <tr>
                                        <th scope="row" class="sticky left-0 z-10 border-b border-borde bg-superficie px-4 py-3 align-top font-semibold text-texto">
                                            {{ $row['label'] }}
                                            @unless($row['complete'])
                                                <span class="mt-1 flex items-start gap-1 text-xs font-normal text-salud-ambar">
                                                    <x-icon name="alert-triangle" size="size-3.5" class="mt-0.5" /><span>{{ implode('. ', $row['reasons']) }}</span>
                                                </span>
                                            @endunless
                                        </th>
                                        @foreach ($members as $member)
                                            @php($letter = $row['cells'][$member['id']] ?? null)
                                            <td class="border-b border-borde px-2 py-2 text-center">
                                                @if($editable && ! $member['left'])
                                                    <select name="raci[{{ $row['id'] }}][{{ $member['id'] }}]" aria-label="{{ $member['name'] }} en {{ $row['label'] }}"
                                                            class="min-h-11 w-20 rounded-xl border border-texto-secundario bg-superficie px-2 text-base text-texto">
                                                        <option value="">-</option>
                                                        @foreach ($roles as $role)
                                                            <option value="{{ $role->value }}" @selected($letter === $role->value)>{{ $role->value }}</option>
                                                        @endforeach
                                                    </select>
                                                @else
                                                    <span class="font-mono font-semibold text-texto">{{ $letter ?? '-' }}</span>
                                                    @if($editable && $letter !== null)
                                                        <input type="hidden" name="raci[{{ $row['id'] }}][{{ $member['id'] }}]" value="{{ $letter }}">
                                                    @endif
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if($editable)
                        <div class="mt-4 flex justify-end">
                            <button type="submit" class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-5 text-sm font-semibold text-white transition hover:bg-primario-hover">
                                <x-icon name="check" size="size-4" /><span>Guardar matriz</span>
                            </button>
                        </div>
                    @endif
                </form>
            @endif
        </section>
    </div>
@endsection
