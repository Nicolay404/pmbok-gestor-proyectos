@extends('layouts.app')

@php
    $statusSetting = $statuses[$project->status->value];
@endphp

@section('titulo', $project->name.' | Informe final, versión '.$report->version)
@section('migas', 'Portafolio / '.$project->name.' / Cierre / Informe final / Versión '.$report->version)
@section('encabezado', $project->name)

@section('acciones')
    <x-status-badge :setting="$statusSetting" />
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="closing" />
        <x-closing-nav :project="$project" active="report" />

        <section aria-labelledby="version-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <h2 id="version-titulo" class="text-xl font-bold text-texto">Informe final, versión {{ $report->version }}</h2>
            <p class="mt-1 text-sm text-texto-secundario">Guardado el {{ $report->report_date->toDateString() }}. Las cifras están congeladas.</p>

            <div class="mt-4">
                @include('projects.closing.partials.figures', ['figures' => $report->figures])
            </div>

            <h3 class="mt-5 text-base font-bold text-texto">Conclusión del gerente</h3>
            <p class="mt-1 whitespace-pre-line text-sm text-texto">{{ $report->conclusion }}</p>

            <a href="{{ route('closing.report', $project) }}" class="mt-4 inline-flex min-h-11 items-center text-sm font-semibold text-primario">Volver al informe</a>
        </section>
    </div>
@endsection
