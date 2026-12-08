@extends('layouts.app')

@php
    $statusSetting = $statuses[$project->status->value];
@endphp

@section('titulo', $project->name.' | Lecciones del cierre')
@section('migas', 'Portafolio / '.$project->name.' / Cierre / Lecciones aprendidas')
@section('encabezado', $project->name)

@section('acciones')
    <x-status-badge :setting="$statusSetting" />
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="closing" />
        <x-closing-nav :project="$project" active="lessons" />

        <section aria-labelledby="consolidacion-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <h2 id="consolidacion-titulo" class="text-xl font-bold text-texto">Lecciones aprendidas</h2>
            <p class="mt-1 text-sm text-texto-secundario">
                Revisa las lecciones registradas durante el proyecto, añade las que falten y confirma la consolidación.
                Tras el cierre quedan disponibles para otros proyectos del portafolio.
            </p>

            <p class="mt-4 inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-sm font-semibold {{ $isCurrent ? 'border-salud-verde bg-salud-verde-fondo text-salud-verde' : 'border-salud-ambar bg-salud-ambar-fondo text-salud-ambar' }}">
                <x-icon :name="$isCurrent ? 'check-circle' : 'alert-triangle'" size="size-4" />
                @if($isCurrent)
                    Consolidación confirmada el {{ $consolidation->confirmed_at->format('d/m/Y') }} con {{ $consolidation->lessons_count }} lección(es)
                @elseif($consolidation !== null)
                    La consolidación quedó desactualizada: las lecciones cambiaron desde que se confirmó
                @else
                    Todavía no se ha confirmado la consolidación
                @endif
            </p>

            @if($canManage)
                <form method="POST" action="{{ route('closing.lessons.confirm', $project) }}" class="mt-4">
                    @csrf
                    <button type="submit" class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">
                        <x-icon name="check-circle" size="size-4" />
                        <span>{{ $isCurrent ? 'Volver a confirmar' : 'Confirmar consolidación' }}</span>
                    </button>
                </form>
            @endif
        </section>

        @if($canManage)
            <section aria-labelledby="nueva-leccion-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
                <h3 id="nueva-leccion-titulo" class="text-base font-bold text-texto">Registrar lección aprendida</h3>
                <form method="POST" action="{{ route('closing.lessons.store', $project) }}" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @csrf
                    <div class="sm:col-span-2 lg:col-span-4">
                        <label for="les-title" class="block text-xs font-semibold text-texto">Título *</label>
                        <input id="les-title" type="text" name="title" value="{{ old('title') }}" required maxlength="160"
                               @error('title') aria-describedby="les-title-error" @enderror
                               class="mt-1 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm" />
                        @error('title')<p id="les-title-error" class="mt-1 text-xs font-semibold text-salud-rojo">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="les-domain" class="block text-xs font-semibold text-texto">Dominio PMBOK 7 *</label>
                        <select id="les-domain" name="domain" required class="mt-1 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm">
                            @foreach ($domains as $dom)
                                <option value="{{ $dom->value }}" @selected(old('domain') === $dom->value)>{{ $dom->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="les-phase" class="block text-xs font-semibold text-texto">Fase *</label>
                        <select id="les-phase" name="phase" required class="mt-1 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm">
                            @foreach ($phases as $ph)
                                <option value="{{ $ph->value }}" @selected(old('phase', $project->current_phase->value) === $ph->value)>{{ $ph->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="les-cat" class="block text-xs font-semibold text-texto">Categoría *</label>
                        <select id="les-cat" name="category" required class="mt-1 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->value }}" @selected(old('category') === $cat->value)>{{ $cat->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="les-date" class="block text-xs font-semibold text-texto">Fecha *</label>
                        <input id="les-date" type="date" name="recorded_on" value="{{ old('recorded_on', now()->toDateString()) }}" required
                               class="mt-1 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 font-mono text-sm" />
                    </div>
                    <div class="sm:col-span-2">
                        <label for="les-sit" class="block text-xs font-semibold text-texto">Situación observada *</label>
                        <textarea id="les-sit" name="situation" rows="3" required class="mt-1 block w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm">{{ old('situation') }}</textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="les-rec" class="block text-xs font-semibold text-texto">Recomendación *</label>
                        <textarea id="les-rec" name="recommendation" rows="3" required class="mt-1 block w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm">{{ old('recommendation') }}</textarea>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-4">
                        <button type="submit" class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-6 text-sm font-semibold text-white hover:bg-primario-hover">
                            <x-icon name="plus" size="size-4" />
                            <span>Guardar lección</span>
                        </button>
                    </div>
                </form>
            </section>
        @endif

        @forelse($groups as $group)
            <section aria-labelledby="dominio-{{ $group['domain']->value }}" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
                <h3 id="dominio-{{ $group['domain']->value }}" class="text-base font-bold text-texto">{{ $group['domain']->label() }}</h3>
                <ul class="mt-3 space-y-3">
                    @foreach($group['lessons'] as $lesson)
                        <li class="rounded-xl border border-borde p-4">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <p class="text-sm font-bold text-texto">{{ $lesson->title }}</p>
                                <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold {{ $lesson->category->badgeClasses() }}">{{ $lesson->category->label() }}</span>
                            </div>
                            <dl class="mt-2 grid gap-3 text-sm sm:grid-cols-2">
                                <div>
                                    <dt class="text-xs font-semibold text-texto-secundario">Situación</dt>
                                    <dd class="mt-0.5 text-texto">{{ $lesson->situation }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold text-texto-secundario">Recomendación</dt>
                                    <dd class="mt-0.5 text-texto">{{ $lesson->recommendation }}</dd>
                                </div>
                            </dl>
                        </li>
                    @endforeach
                </ul>
            </section>
        @empty
            <p class="rounded-tarjeta border border-borde bg-superficie p-5 text-sm text-texto-secundario">El proyecto todavía no tiene lecciones aprendidas registradas.</p>
        @endforelse
    </div>
@endsection
