@extends('layouts.app')

@php
    $field = 'block min-h-11 w-full rounded-xl border border-texto-secundario/65 bg-superficie px-3.5 py-2 text-base text-texto transition';
    $button = 'inline-flex min-h-11 items-center gap-1.5 rounded-full border border-borde bg-superficie px-4 text-sm font-semibold text-texto transition hover:border-primario hover:bg-primario-suave hover:text-primario';
    $activeCount = $categories->where('active', true)->count();
    $inactiveCount = $categories->count() - $activeCount;
@endphp

@section('titulo', 'Categorías de riesgo')
@section('migas', 'Configuración / Categorías de riesgo')
@section('encabezado', 'Categorías de riesgo')

@section('contenido')
    <div class="space-y-6">
        <section aria-labelledby="catalogo-titulo" class="overflow-hidden rounded-tarjeta border border-borde bg-superficie shadow-2xs">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-borde bg-primario-suave/65 px-5 py-4 sm:px-6">
                <div class="flex max-w-3xl items-start gap-3">
                    <span class="mt-0.5 flex size-10 shrink-0 items-center justify-center rounded-xl bg-superficie text-primario shadow-2xs" aria-hidden="true">
                        <x-icon name="alert-triangle" size="size-5" />
                    </span>
                    <div>
                        <h2 id="catalogo-titulo" class="text-lg font-bold text-texto">Catálogo de categorías</h2>
                        <p class="mt-0.5 text-sm leading-relaxed text-texto">
                            Los gerentes eligen una de estas categorías al registrar un riesgo. Una categoría desactivada no se ofrece en riesgos nuevos y los riesgos existentes conservan el nombre con el que se registraron.
                        </p>
                    </div>
                </div>

                <ul class="flex flex-wrap items-center gap-2" aria-label="Totales del catálogo">
                    <li class="inline-flex items-center gap-1.5 rounded-full border border-salud-verde bg-salud-verde-fondo px-3 py-1 text-sm font-semibold text-salud-verde">
                        <strong class="font-mono">{{ $activeCount }}</strong> {{ $activeCount === 1 ? 'activa' : 'activas' }}
                    </li>
                    @if($inactiveCount > 0)
                        <li class="inline-flex items-center gap-1.5 rounded-full border border-borde bg-superficie px-3 py-1 text-sm font-medium text-texto-secundario">
                            <strong class="font-mono text-texto">{{ $inactiveCount }}</strong> {{ $inactiveCount === 1 ? 'inactiva' : 'inactivas' }}
                        </li>
                    @endif
                </ul>
            </div>

            <form method="POST" action="{{ route('risk-categories.store') }}" class="flex flex-wrap items-end gap-3 border-b border-borde px-5 py-4 sm:px-6">
                @csrf
                <input type="hidden" name="_row" value="new">
                <div class="min-w-64 flex-1">
                    <label for="new_category_name" class="block text-sm font-semibold text-texto">Nueva categoría</label>
                    <input id="new_category_name" name="name" type="text" required maxlength="80" value="{{ old('_row') === 'new' ? old('name') : '' }}" class="mt-1.5 {{ $field }}"
                           @if(old('_row') === 'new' && $errors->has('name')) aria-invalid="true" aria-describedby="new_category_name_error" @endif>
                    @if(old('_row') === 'new') @error('name') <p id="new_category_name_error" class="mt-1.5 flex items-center gap-1.5 text-sm font-medium text-salud-rojo"><x-icon name="x-circle" size="size-4" />{{ $message }}</p> @enderror @endif
                </div>
                <button type="submit" class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-5 text-sm font-semibold text-white transition hover:bg-primario-hover active:scale-[0.985]">
                    <x-icon name="plus" size="size-4" /><span>Añadir</span>
                </button>
            </form>

            <ul aria-label="Categorías de riesgo">
                @foreach ($categories as $category)
                    @php($rowKey = (string) $category->getKey())
                    <li class="flex flex-wrap items-end justify-between gap-3 border-b border-borde px-5 py-3.5 transition-colors last:border-b-0 hover:bg-primario-suave/30 focus-within:bg-primario-suave/20 sm:px-6 {{ $category->active ? '' : 'bg-fondo/40' }}">
                        <form method="POST" action="{{ route('risk-categories.update', $category) }}" class="flex min-w-64 flex-1 flex-wrap items-end gap-2">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="_row" value="{{ $rowKey }}">
                            <div class="min-w-48 flex-1">
                                <label for="category_{{ $rowKey }}" class="block text-sm font-semibold text-texto-secundario">Nombre</label>
                                <input id="category_{{ $rowKey }}" name="name" type="text" required maxlength="80" value="{{ old('_row') === $rowKey ? old('name') : $category->name }}" class="mt-1 {{ $field }}"
                                       @if(old('_row') === $rowKey && $errors->has('name')) aria-invalid="true" aria-describedby="category_{{ $rowKey }}_error" @endif>
                                @if(old('_row') === $rowKey) @error('name') <p id="category_{{ $rowKey }}_error" class="mt-1.5 flex items-center gap-1.5 text-sm font-medium text-salud-rojo"><x-icon name="x-circle" size="size-4" />{{ $message }}</p> @enderror @endif
                            </div>
                            <button type="submit" class="{{ $button }}"><x-icon name="check" size="size-4" /><span>Guardar<span class="sr-only"> el nombre de {{ $category->name }}</span></span></button>
                        </form>

                        <div class="flex items-center gap-3">
                            @if($category->active)
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-salud-verde bg-salud-verde-fondo px-2.5 py-0.5 text-sm font-semibold text-salud-verde"><x-icon name="check-circle" size="size-3.5" /><span>Activa</span></span>
                                <form method="POST" action="{{ route('risk-categories.deactivate', $category) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="{{ $button }}"><x-icon name="pause" size="size-4" /><span>Desactivar<span class="sr-only"> {{ $category->name }}</span></span></button>
                                </form>
                            @else
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-borde bg-fondo px-2.5 py-0.5 text-sm font-semibold text-texto-secundario"><x-icon name="pause" size="size-3.5" /><span>Inactiva</span></span>
                                <form method="POST" action="{{ route('risk-categories.reactivate', $category) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="{{ $button }}"><x-icon name="play" size="size-4" /><span>Reactivar<span class="sr-only"> {{ $category->name }}</span></span></button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
@endsection
