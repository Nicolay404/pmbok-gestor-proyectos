@extends('layouts.app')

@php
    $statusSetting = $statuses[$project->status->value];
@endphp

@section('titulo', $project->name.' | Verificación de cierre')
@section('migas', 'Portafolio / '.$project->name.' / Cierre / Verificación')
@section('encabezado', $project->name)

@section('acciones')
    <x-status-badge :setting="$statusSetting" />
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="closing" />
        <x-closing-nav :project="$project" active="summary" />

        <section aria-labelledby="cierre-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <h2 id="cierre-titulo" class="text-xl font-bold text-texto">Verificación de cierre</h2>
            <p class="mt-1 text-sm text-texto-secundario">
                El proyecto solo puede cerrarse cuando todos los entregables están aceptados y no quedan solicitudes de cambio pendientes.
                El estado se recalcula cada vez que abres esta página.
            </p>

            <p class="mt-4 inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-sm font-semibold {{ $conditions['can_close'] ? 'border-salud-verde bg-salud-verde-fondo text-salud-verde' : 'border-salud-rojo bg-salud-rojo-fondo text-salud-rojo' }}">
                <x-icon :name="$conditions['can_close'] ? 'check-circle' : 'alert-triangle'" size="size-4" />
                {{ $conditions['can_close'] ? 'Las condiciones de cierre se cumplen' : 'No se puede aprobar el cierre todavía' }}
            </p>

            @if($missing !== [])
                <div class="mt-4 text-sm text-texto">
                    <p class="font-semibold">Entregables obligatorios de la fase que faltan:</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-5">
                        @foreach($missing as $item)
                            <li>{{ $item['name'] }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if($canManage)
                <button type="button" data-open-dialog="dlg-approval"
                        class="mt-4 inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-5 text-sm font-semibold text-white transition hover:bg-primario-hover">
                    <x-icon name="check-circle" size="size-4" />
                    <span>Registrar aprobación del cierre</span>
                </button>
            @endif
        </section>

        <section aria-labelledby="entregables-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h3 id="entregables-titulo" class="text-base font-bold text-texto">Entregables aceptados</h3>
                <p class="inline-flex items-center gap-1.5 text-sm font-semibold {{ $conditions['deliveries']['met'] ? 'text-salud-verde' : 'text-salud-rojo' }}">
                    <x-icon :name="$conditions['deliveries']['met'] ? 'check-circle' : 'alert-triangle'" size="size-4" />
                    {{ $conditions['deliveries']['met'] ? 'Cumplida' : 'No cumplida' }}
                </p>
            </div>
            <p class="mt-1 text-sm text-texto-secundario">
                Aceptados: <strong class="font-mono text-texto">{{ $conditions['deliveries']['accepted'] }}</strong>
                de <strong class="font-mono text-texto">{{ $conditions['deliveries']['total'] }}</strong>.
            </p>
            @if($conditions['deliveries']['pending'] !== [])
                <table class="mt-3 w-full text-left text-sm">
                    <caption class="sr-only">Entregables que todavía no están aceptados</caption>
                    <thead>
                        <tr class="border-b border-borde text-xs text-texto-secundario">
                            <th scope="col" class="py-2 pr-3 font-semibold">Entregable</th>
                            <th scope="col" class="py-2 font-semibold">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($conditions['deliveries']['pending'] as $row)
                            <tr class="border-b border-borde/60">
                                <td class="py-2 pr-3 text-texto">{{ $row['label'] }}</td>
                                <td class="py-2 text-texto-secundario">{{ $row['status'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <a href="{{ $conditions['deliveries']['link'] }}" class="mt-3 inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-primario">
                    Ir a los entregables <x-icon name="chevron-right" size="size-4" />
                </a>
            @endif
        </section>

        <section aria-labelledby="cambios-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h3 id="cambios-titulo" class="text-base font-bold text-texto">Solicitudes de cambio resueltas</h3>
                <p class="inline-flex items-center gap-1.5 text-sm font-semibold {{ $conditions['changes']['met'] ? 'text-salud-verde' : 'text-salud-rojo' }}">
                    <x-icon :name="$conditions['changes']['met'] ? 'check-circle' : 'alert-triangle'" size="size-4" />
                    {{ $conditions['changes']['met'] ? 'Cumplida' : 'No cumplida' }}
                </p>
            </div>
            @if($conditions['changes']['pending'] === [])
                <p class="mt-1 text-sm text-texto-secundario">No hay solicitudes de cambio pendientes.</p>
            @else
                <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-texto">
                    @foreach($conditions['changes']['pending'] as $row)
                        <li><span class="font-mono">{{ $row['code'] }}</span>: {{ $row['title'] }}</li>
                    @endforeach
                </ul>
                <a href="{{ $conditions['changes']['link'] }}" class="mt-3 inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-primario">
                    Ir a las solicitudes de cambio <x-icon name="chevron-right" size="size-4" />
                </a>
            @endif
        </section>

        <section aria-labelledby="incidentes-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h3 id="incidentes-titulo" class="text-base font-bold text-texto">Incidentes abiertos</h3>
                <p class="inline-flex items-center gap-1.5 text-sm font-semibold {{ $conditions['incidents']['warning'] ? 'text-salud-ambar' : 'text-salud-verde' }}">
                    <x-icon :name="$conditions['incidents']['warning'] ? 'alert-triangle' : 'check-circle'" size="size-4" />
                    {{ $conditions['incidents']['warning'] ? 'Advertencia' : 'Sin incidentes abiertos' }}
                </p>
            </div>
            @if($conditions['incidents']['warning'])
                <p class="mt-1 text-sm text-texto-secundario">
                    Hay <strong class="font-mono text-texto">{{ $conditions['incidents']['open'] }}</strong> incidente(s) sin resolver. No impiden el cierre, pero conviene revisarlos.
                </p>
                <a href="{{ $conditions['incidents']['link'] }}" class="mt-3 inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-primario">
                    Ir a los incidentes <x-icon name="chevron-right" size="size-4" />
                </a>
            @else
                <p class="mt-1 text-sm text-texto-secundario">No hay incidentes sin resolver.</p>
            @endif
        </section>
    </div>

    @if($canManage)
        @include('projects.partials.approval-dialog', ['project' => $project, 'activeStakeholders' => $activeStakeholders])
    @endif
@endsection
