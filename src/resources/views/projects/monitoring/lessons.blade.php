@extends('layouts.app')

@php
    $statusSetting = $statuses[$project->status->value];
@endphp

@section('titulo', $project->name.' | Lecciones aprendidas')
@section('migas', 'Portafolio / '.$project->name.' / Seguimiento / Lecciones aprendidas')
@section('encabezado', $project->name)

@section('acciones')
    <div class="flex flex-wrap items-center gap-2.5">
        <x-status-badge :setting="$statusSetting" />
    </div>
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="monitoring" />
        <x-monitoring-nav :project="$project" active="lessons" />

        <section aria-labelledby="lecciones-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 id="lecciones-titulo" class="text-xl font-bold text-texto">Lecciones aprendidas en curso</h2>
                    <p class="mt-1 text-sm text-texto-secundario">
                        Total registradas en el proyecto: <strong class="font-mono text-texto">{{ $totalCount }}</strong>.
                    </p>
                </div>

                <search aria-label="Filtrar lecciones aprendidas">
                    <form method="GET" action="{{ route('lessons.index', $project) }}" class="flex flex-wrap items-end gap-2.5">
                        <div>
                            <label for="f-dominio" class="block text-xs font-semibold text-texto">Dominio PMBOK 7</label>
                            <select id="f-dominio" name="dominio" class="mt-1 block min-h-11 rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm">
                                <option value="">Todos los dominios</option>
                                @foreach ($domains as $dom)
                                    <option value="{{ $dom->value }}" @selected($domainFilter === $dom->value)>{{ $dom->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="f-cat" class="block text-xs font-semibold text-texto">Categoría</label>
                            <select id="f-cat" name="categoria" class="mt-1 block min-h-11 rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm">
                                <option value="">Todas</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->value }}" @selected($categoryFilter === $cat->value)>{{ $cat->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">
                            Filtrar
                        </button>
                    </form>
                </search>
            </div>
        </section>

        @if($canManage)
            <section aria-labelledby="nueva-leccion-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
                <h3 id="nueva-leccion-titulo" class="text-base font-bold text-texto">Registrar lección aprendida</h3>
                <form method="POST" action="{{ route('lessons.store', $project) }}" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @csrf
                    <div class="sm:col-span-2 lg:col-span-4">
                        <label for="les-title" class="block text-xs font-semibold text-texto">Título *</label>
                        <input id="les-title" type="text" name="title" value="{{ old('title') }}" required maxlength="160"
                               class="mt-1 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm" />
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

        <div class="space-y-4">
            @forelse ($lessons as $lesson)
                <article class="rounded-tarjeta border border-borde bg-superficie p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="text-base font-bold text-texto">{{ $lesson->title }}</h3>
                            <p class="mt-1 text-xs text-texto-secundario">
                                Dominio: <strong>{{ $lesson->domain->label() }}</strong>,
                                Fase: <strong>{{ $lesson->phase->label() }}</strong>,
                                Registrada el <time class="font-mono">{{ $lesson->recorded_on->format('d/m/Y') }}</time>
                            </p>
                        </div>
                        <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold {{ $lesson->category->badgeClasses() }}">
                            {{ $lesson->category->label() }}
                        </span>
                    </div>

                    <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                        <div class="rounded-xl bg-fondo/40 p-3">
                            <dt class="text-xs font-semibold text-texto-secundario">Situación</dt>
                            <dd class="mt-1 text-texto">{{ $lesson->situation }}</dd>
                        </div>
                        <div class="rounded-xl bg-fondo/40 p-3">
                            <dt class="text-xs font-semibold text-texto-secundario">Recomendación</dt>
                            <dd class="mt-1 text-texto">{{ $lesson->recommendation }}</dd>
                        </div>
                    </dl>

                    @if($canManage)
                        <div class="mt-3 flex flex-wrap items-center justify-end gap-2">
                            <form method="POST" action="{{ route('lessons.destroy', [$project, $lesson]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex min-h-10 items-center gap-1.5 rounded-full border border-salud-rojo bg-superficie px-3.5 text-xs font-semibold text-salud-rojo hover:bg-salud-rojo-fondo">
                                    <x-icon name="trash" size="size-3.5" />
                                    <span>Eliminar</span>
                                </button>
                            </form>
                        </div>
                    @endif
                </article>
            @empty
                <p class="rounded-tarjeta border border-dashed border-borde bg-fondo/40 p-6 text-center text-sm text-texto-secundario">
                    No hay lecciones aprendidas que coincidan con el filtro seleccionado.
                </p>
            @endforelse
        </div>
    </div>
@endsection
