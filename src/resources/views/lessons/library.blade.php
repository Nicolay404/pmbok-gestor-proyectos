@extends('layouts.app')

@php
    $domainLabel = collect($domains)->first(fn ($d) => $d->value === $domainFilter)?->label();
    $categoryLabel = collect($categories)->first(fn ($c) => $c->value === $categoryFilter)?->label();
    $activeFilters = array_filter([
        'dominio' => $domainLabel ? 'Dominio: '.$domainLabel : null,
        'categoria' => $categoryLabel ? 'Categoría: '.$categoryLabel : null,
        'q' => filled($text) ? 'Texto: '.$text : null,
    ]);
    $currentFilters = array_filter(['dominio' => $domainFilter, 'categoria' => $categoryFilter, 'q' => $text], fn ($v) => filled($v));
    $byCategory = $rows->groupBy(fn (array $row): string => $row['lesson']->category->value);
    $fieldClasses = 'mt-1.5 block min-h-11 w-full rounded-xl border border-texto-secundario/65 bg-superficie px-3.5 py-2 text-sm text-texto transition';
@endphp

@section('titulo', 'Biblioteca de lecciones aprendidas')
@section('migas', 'Inicio / Lecciones aprendidas')
@section('encabezado', 'Biblioteca de lecciones aprendidas')

@section('contenido')
    <div class="space-y-6">
        <section aria-labelledby="biblioteca-titulo" class="overflow-hidden rounded-tarjeta border border-borde bg-superficie shadow-2xs">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-borde bg-primario-suave/65 px-5 py-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-superficie text-primario shadow-2xs" aria-hidden="true">
                        <x-icon name="file-text" size="size-5" />
                    </span>
                    <div>
                        <h2 id="biblioteca-titulo" class="text-lg font-bold text-texto">Lecciones de proyectos cerrados</h2>
                        <p class="text-sm text-texto-secundario">
                            Las lecciones de un proyecto quedan disponibles para el resto del portafolio cuando se aprueba su cierre.
                        </p>
                    </div>
                </div>

                @if($hasAny)
                    <ul class="flex flex-wrap items-center gap-2" aria-label="Resumen de lecciones mostradas">
                        <li class="inline-flex items-center gap-1.5 rounded-full border border-borde bg-superficie px-3 py-1 text-sm font-medium text-texto-secundario" aria-live="polite">
                            Mostrando <strong class="font-mono text-texto">{{ $rows->count() }}</strong> {{ $rows->count() === 1 ? 'lección' : 'lecciones' }}
                        </li>
                        @foreach($categories as $cat)
                            @if(($byCategory[$cat->value] ?? collect())->isNotEmpty())
                                <li class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-sm font-semibold {{ $cat->badgeClasses() }}">
                                    {{ $cat->label() }}
                                    <span class="font-mono">{{ $byCategory[$cat->value]->count() }}</span>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                @endif
            </div>

            <search aria-label="Filtrar lecciones aprendidas" class="block px-5 py-4 sm:px-6">
                <form method="GET" action="{{ route('lessons.library') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1.4fr_auto] lg:items-end">
                    <div>
                        <label for="f-dominio" class="block text-sm font-semibold text-texto">Dominio PMBOK 7</label>
                        <select id="f-dominio" name="dominio" class="{{ $fieldClasses }}">
                            <option value="">Todos los dominios</option>
                            @foreach ($domains as $dom)
                                <option value="{{ $dom->value }}" @selected($domainFilter === $dom->value)>{{ $dom->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="f-categoria" class="block text-sm font-semibold text-texto">Categoría</label>
                        <select id="f-categoria" name="categoria" class="{{ $fieldClasses }}">
                            <option value="">Todas</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->value }}" @selected($categoryFilter === $cat->value)>{{ $cat->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="f-texto" class="block text-sm font-semibold text-texto">Buscar texto</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-texto-secundario" aria-hidden="true">
                                <x-icon name="search" size="size-4" />
                            </span>
                            <input id="f-texto" type="search" name="q" value="{{ $text }}" maxlength="100"
                                   placeholder="Título, situación o recomendación"
                                   class="{{ $fieldClasses }} pl-10 placeholder:text-texto-secundario" />
                        </div>
                    </div>
                    <button type="submit" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-full bg-primario px-6 text-sm font-semibold text-white transition hover:bg-primario-hover active:scale-[0.985]">
                        <x-icon name="sliders" size="size-4" />
                        <span>Filtrar</span>
                    </button>
                </form>

                @if($activeFilters !== [])
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        @foreach($activeFilters as $key => $label)
                            <a href="{{ route('lessons.library', array_diff_key($currentFilters, [$key => true])) }}"
                               aria-label="Quitar filtro {{ $label }}"
                               class="inline-flex min-h-11 items-center gap-1.5 rounded-full border border-primario/30 bg-superficie px-3.5 text-sm font-semibold text-primario no-underline transition hover:border-primario hover:bg-primario hover:text-white">
                                <span>{{ $label }}</span>
                                <x-icon name="x" size="size-3.5" />
                            </a>
                        @endforeach
                        <a href="{{ route('lessons.library') }}"
                           class="inline-flex min-h-11 items-center rounded-full px-3 text-sm font-semibold text-texto-secundario underline-offset-4 hover:text-primario hover:underline">
                            Limpiar filtros
                        </a>
                    </div>
                @endif
            </search>
        </section>

        @if($rows->isEmpty())
            <section class="rounded-tarjeta border border-borde bg-superficie p-10 text-center" aria-live="polite">
                <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-primario-suave text-primario" aria-hidden="true">
                    <x-icon name="file-text" size="size-6" />
                </span>
                <p class="mt-4 text-base font-bold text-texto">
                    {{ $hasAny ? 'No hay lecciones que coincidan con los filtros.' : 'Todavía no hay lecciones: aparecerán cuando se cierre el primer proyecto.' }}
                </p>
                @if($hasAny)
                    <p class="mt-1 text-sm text-texto-secundario">Cambia el dominio, la categoría o el texto para ver más resultados.</p>
                    <a href="{{ route('lessons.library') }}"
                       class="mt-4 inline-flex min-h-11 items-center justify-center rounded-full border border-texto-secundario px-5 text-sm font-medium text-texto no-underline transition hover:bg-fondo">
                        Quitar filtros
                    </a>
                @else
                    <p class="mt-1 text-sm text-texto-secundario">Cada cierre aprobado suma sus lecciones a esta biblioteca.</p>
                    <a href="{{ route('projects.index') }}"
                       class="mt-4 inline-flex min-h-11 items-center justify-center gap-2 rounded-full bg-primario px-5 text-sm font-semibold text-white no-underline transition hover:bg-primario-hover">
                        <x-icon name="folder" size="size-4" />
                        <span>Ir al portafolio</span>
                    </a>
                @endif
            </section>
        @else
            <ul class="grid gap-4 xl:grid-cols-2" aria-label="Lecciones aprendidas">
                @foreach($rows as $row)
                    @php($lesson = $row['lesson'])
                    @php($origin = $row['project'])
                    <li class="anim-stagger" style="--stagger: {{ $loop->index }};">
                        <article class="flex h-full flex-col rounded-tarjeta border border-borde bg-superficie p-5 shadow-2xs transition-shadow duration-200 hover:shadow-md sm:p-6">
                            <header class="flex flex-wrap items-start justify-between gap-3">
                                <h3 class="min-w-0 flex-1 text-lg font-bold leading-snug text-texto">{{ $lesson->title }}</h3>
                                <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3 py-1 text-sm font-semibold {{ $lesson->category->badgeClasses() }}">
                                    <x-icon :name="$lesson->category->value === 'positive' ? 'check-circle' : 'alert-triangle'" size="size-3.5" />
                                    {{ $lesson->category->label() }}
                                </span>
                            </header>

                            <dl class="mt-4 grid flex-1 gap-3 text-sm sm:grid-cols-2">
                                <div class="rounded-xl bg-fondo p-4">
                                    <dt class="text-sm font-semibold text-texto-secundario">Situación</dt>
                                    <dd class="mt-1.5 text-base leading-relaxed text-texto">{{ $lesson->situation }}</dd>
                                </div>
                                <div class="rounded-xl bg-primario-suave p-4">
                                    <dt class="text-sm font-semibold text-primario">Recomendación</dt>
                                    <dd class="mt-1.5 text-base leading-relaxed text-texto">{{ $lesson->recommendation }}</dd>
                                </div>
                            </dl>

                            <footer class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-borde pt-4 text-sm text-texto-secundario">
                                <span class="inline-flex items-center gap-1.5">
                                    <x-icon name="folder" size="size-4" class="text-primario" />
                                    <span>Proyecto de origen:</span>
                                    @can('view', $origin)
                                        <a href="{{ route('closing.index', $origin) }}" class="font-semibold text-primario underline-offset-4 hover:underline">{{ $origin->name }}</a>
                                    @else
                                        <strong class="text-texto">{{ $origin->name }}</strong>
                                    @endcan
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <x-icon name="clipboard" size="size-4" class="text-primario" />
                                    <span>Dominio:</span> <strong class="text-texto">{{ $lesson->domain->label() }}</strong>
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <x-icon name="calendar" size="size-4" class="text-primario" />
                                    <span>Registrada el</span> <time class="font-mono text-texto" datetime="{{ $lesson->recorded_on->toDateString() }}">{{ $lesson->recorded_on->format('d/m/Y') }}</time>
                                </span>
                            </footer>
                        </article>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
