@extends('layouts.app')

@php
    $field = 'block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto';
    $button = 'inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-4 text-sm font-medium text-texto hover:bg-fondo';
@endphp

@section('titulo', 'Categorías de riesgo')
@section('migas', 'Configuración / Categorías de riesgo')
@section('encabezado', 'Categorías de riesgo')

@section('contenido')
    <div class="space-y-6">
        <section aria-labelledby="catalogo-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <h2 id="catalogo-titulo" class="text-xl font-bold text-texto">Catálogo de categorías</h2>
            <p class="mt-1 max-w-prose text-sm text-texto-secundario">
                Los gerentes eligen una de estas categorías al registrar un riesgo. Una categoría desactivada no se ofrece en riesgos nuevos y los riesgos existentes conservan el nombre con el que se registraron.
            </p>

            <form method="POST" action="{{ route('risk-categories.store') }}" class="mt-5 flex flex-wrap items-end gap-3">
                @csrf
                <input type="hidden" name="_row" value="new">
                <div class="min-w-64 flex-1">
                    <label for="new_category_name" class="block text-sm font-semibold">Nueva categoría</label>
                    <input id="new_category_name" name="name" type="text" required maxlength="80" value="{{ old('_row') === 'new' ? old('name') : '' }}" class="mt-1.5 {{ $field }}"
                           @if(old('_row') === 'new' && $errors->has('name')) aria-invalid="true" aria-describedby="new_category_name_error" @endif>
                    @if(old('_row') === 'new') @error('name') <p id="new_category_name_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
                </div>
                <button type="submit" class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">
                    <x-icon name="plus" size="size-4" /><span>Añadir</span>
                </button>
            </form>

            <ul class="mt-6 divide-y divide-borde rounded-tarjeta border border-borde">
                @foreach ($categories as $category)
                    @php($rowKey = (string) $category->getKey())
                    <li class="flex flex-wrap items-end justify-between gap-3 px-4 py-3">
                        <form method="POST" action="{{ route('risk-categories.update', $category) }}" class="flex min-w-64 flex-1 flex-wrap items-end gap-2">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="_row" value="{{ $rowKey }}">
                            <div class="min-w-48 flex-1">
                                <label for="category_{{ $rowKey }}" class="block text-xs font-semibold text-texto-secundario">Nombre</label>
                                <input id="category_{{ $rowKey }}" name="name" type="text" required maxlength="80" value="{{ old('_row') === $rowKey ? old('name') : $category->name }}" class="mt-1 {{ $field }}"
                                       @if(old('_row') === $rowKey && $errors->has('name')) aria-invalid="true" aria-describedby="category_{{ $rowKey }}_error" @endif>
                                @if(old('_row') === $rowKey) @error('name') <p id="category_{{ $rowKey }}_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
                            </div>
                            <button type="submit" class="{{ $button }}">Guardar<span class="sr-only"> el nombre de {{ $category->name }}</span></button>
                        </form>

                        <div class="flex items-center gap-3">
                            @if($category->active)
                                <span class="inline-flex items-center gap-1 text-sm text-salud-verde"><x-icon name="check-circle" size="size-4" /><span>Activa</span></span>
                                <form method="POST" action="{{ route('risk-categories.deactivate', $category) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="{{ $button }}">Desactivar<span class="sr-only"> {{ $category->name }}</span></button>
                                </form>
                            @else
                                <span class="inline-flex items-center gap-1 text-sm text-texto-secundario"><x-icon name="pause" size="size-4" /><span>Inactiva</span></span>
                                <form method="POST" action="{{ route('risk-categories.reactivate', $category) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="{{ $button }}">Reactivar<span class="sr-only"> {{ $category->name }}</span></button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
@endsection
