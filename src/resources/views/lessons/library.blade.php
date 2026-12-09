@extends('layouts.app')

@section('titulo', 'Biblioteca de lecciones aprendidas')
@section('migas', 'Lecciones aprendidas')
@section('encabezado', 'Biblioteca de lecciones aprendidas')

@section('contenido')
    <div class="space-y-6">
        <section aria-labelledby="biblioteca-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <h2 id="biblioteca-titulo" class="text-xl font-bold text-texto">Lecciones de proyectos cerrados</h2>
            <p class="mt-1 text-sm text-texto-secundario">
                Las lecciones de un proyecto quedan disponibles para el resto del portafolio cuando se aprueba su cierre.
            </p>

            <search aria-label="Filtrar lecciones aprendidas">
                <form method="GET" action="{{ route('lessons.library') }}" class="mt-4 flex flex-wrap items-end gap-2.5">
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
                        <label for="f-categoria" class="block text-xs font-semibold text-texto">Categoría</label>
                        <select id="f-categoria" name="categoria" class="mt-1 block min-h-11 rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm">
                            <option value="">Todas</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->value }}" @selected($categoryFilter === $cat->value)>{{ $cat->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="f-texto" class="block text-xs font-semibold text-texto">Buscar texto</label>
                        <input id="f-texto" type="search" name="q" value="{{ $text }}" maxlength="100"
                               class="mt-1 block min-h-11 rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm" />
                    </div>
                    <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">
                        Filtrar
                    </button>
                </form>
            </search>
        </section>

        @forelse($rows as $row)
            @php($lesson = $row['lesson'])
            @php($origin = $row['project'])
            <article class="rounded-tarjeta border border-borde bg-superficie p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-texto">{{ $lesson->title }}</h3>
                        <p class="mt-1 text-xs text-texto-secundario">
                            Proyecto de origen:
                            @can('view', $origin)
                                <a href="{{ route('closing.index', $origin) }}" class="font-semibold text-primario">{{ $origin->name }}</a>
                            @else
                                <strong>{{ $origin->name }}</strong>
                            @endcan
                            · Dominio: <strong>{{ $lesson->domain->label() }}</strong>
                            · Registrada el <time class="font-mono">{{ $lesson->recorded_on->format('d/m/Y') }}</time>
                        </p>
                    </div>
                    <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold {{ $lesson->category->badgeClasses() }}">{{ $lesson->category->label() }}</span>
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
            </article>
        @empty
            <p class="rounded-tarjeta border border-borde bg-superficie p-5 text-sm text-texto-secundario">
                {{ $hasAny ? 'No hay lecciones que coincidan con los filtros.' : 'Todavía no hay lecciones: aparecerán cuando se cierre el primer proyecto.' }}
            </p>
        @endforelse
    </div>
@endsection
