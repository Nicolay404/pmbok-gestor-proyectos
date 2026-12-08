@extends('layouts.app')

@php
    $statusSetting = $statuses[$project->status->value];
@endphp

@section('titulo', $project->name.' | Informe final')
@section('migas', 'Portafolio / '.$project->name.' / Cierre / Informe final')
@section('encabezado', $project->name)

@section('acciones')
    <x-status-badge :setting="$statusSetting" />
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="closing" />
        <x-closing-nav :project="$project" active="report" />

        <section aria-labelledby="informe-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <h2 id="informe-titulo" class="text-xl font-bold text-texto">Informe final</h2>
            <p class="mt-1 text-sm text-texto-secundario">
                @if($live)
                    Cifras calculadas hoy frente a las líneas base vigentes. Al guardar, quedan congeladas en una versión nueva.
                @else
                    Cifras de la última versión guardada.
                @endif
            </p>

            @if($figures !== null)
                <div class="mt-4">
                    @include('projects.closing.partials.figures', ['figures' => $figures])
                </div>
            @else
                <p class="mt-4 text-sm text-texto-secundario">Sin datos: el proyecto no tiene un informe guardado.</p>
            @endif
        </section>

        @if($canManage)
            <section aria-labelledby="conclusion-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
                <h3 id="conclusion-titulo" class="text-base font-bold text-texto">Conclusión del gerente</h3>
                <form method="POST" action="{{ route('closing.report.store', $project) }}" class="mt-3 space-y-3">
                    @csrf
                    <div>
                        <label for="closing-conclusion" class="block text-xs font-semibold text-texto">Conclusión *</label>
                        <textarea id="closing-conclusion" name="conclusion" rows="5" required minlength="10" maxlength="4000"
                                  aria-describedby="closing-conclusion-ayuda{{ $errors->has('conclusion') ? ' closing-conclusion-error' : '' }}"
                                  class="mt-1 block w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm">{{ old('conclusion') }}</textarea>
                        <p id="closing-conclusion-ayuda" class="mt-1 text-xs text-texto-secundario">Resume el resultado frente a las líneas base y las desviaciones finales.</p>
                        @error('conclusion')
                            <p id="closing-conclusion-error" class="mt-1 text-xs font-semibold text-salud-rojo">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">
                        Guardar nueva versión
                    </button>
                </form>
            </section>
        @endif

        <section aria-labelledby="versiones-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <h3 id="versiones-titulo" class="text-base font-bold text-texto">Versiones guardadas</h3>
            @if($versions->isEmpty())
                <p class="mt-2 text-sm text-texto-secundario">Todavía no hay versiones guardadas.</p>
            @else
                <ul class="mt-3 divide-y divide-borde">
                    @foreach($versions as $version)
                        <li class="flex flex-wrap items-start justify-between gap-2 py-3">
                            <div>
                                <p class="text-sm font-semibold text-texto">Versión {{ $version->version }}
                                    <span class="font-normal text-texto-secundario">del {{ $version->report_date->toDateString() }}</span>
                                </p>
                                <p class="mt-1 whitespace-pre-line text-sm text-texto">{{ $version->conclusion }}</p>
                            </div>
                            <a href="{{ route('closing.report.show', [$project, $version->version]) }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-primario">
                                Ver cifras <x-icon name="chevron-right" size="size-4" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
