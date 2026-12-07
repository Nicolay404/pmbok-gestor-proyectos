@extends('layouts.app')

@section('titulo', 'Estados de proyecto')
@section('migas', 'Configuración / Estados de proyecto')
@section('encabezado', 'Estados de proyecto')

@section('contenido')
    <p class="mb-6 max-w-3xl text-sm text-texto-secundario">
        Puedes cambiar cómo se ve cada estado: nombre, descripción y color. Lo que permite cada estado no cambia.
        Los colores de la lista mantienen el contraste con el texto y el estado siempre se muestra con su nombre.
    </p>

    <div class="grid gap-6 lg:grid-cols-2">
        @foreach ($statuses as $key => $setting)
            @php
                $own = old('_status') === $key;
                $fieldClasses = 'mt-1.5 block min-h-12 w-full rounded-xl border bg-superficie px-3.5 py-2 text-base text-texto';
                $border = fn (string $field): string => $own && $errors->has($field) ? 'border-salud-rojo' : 'border-texto-secundario';
                $selectedColor = $own ? old('color_token') : $setting->color_token;
            @endphp
            <section aria-labelledby="estado-{{ $key }}" class="rounded-tarjeta border border-borde bg-superficie p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="estado-{{ $key }}" class="text-base font-bold">{{ $setting->status()->defaultLabel() }}</h2>
                    <span class="text-sm text-texto-secundario">Vista previa: <x-status-badge :setting="$setting" /></span>
                </div>

                <form method="POST" action="{{ route('statuses.update', $key) }}" class="mt-4 space-y-4" novalidate>
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_status" value="{{ $key }}">

                    <div>
                        <label for="label-{{ $key }}" class="block text-sm font-semibold">Nombre visible</label>
                        <input id="label-{{ $key }}" name="label" type="text" required minlength="2" maxlength="40"
                               value="{{ $own ? old('label') : $setting->label }}"
                               @if($own && $errors->has('label')) aria-invalid="true" aria-describedby="label-{{ $key }}-error" @endif
                               class="{{ $fieldClasses }} {{ $border('label') }}">
                        @if($own && $errors->has('label'))
                            <p id="label-{{ $key }}-error" class="mt-1 text-sm font-medium text-salud-rojo">{{ $errors->first('label') }}</p>
                        @endif
                    </div>

                    <div>
                        <label for="description-{{ $key }}" class="block text-sm font-semibold">Descripción</label>
                        <input id="description-{{ $key }}" name="description" type="text" maxlength="200"
                               value="{{ $own ? old('description') : $setting->description }}"
                               class="{{ $fieldClasses }} {{ $border('description') }}">
                    </div>

                    <fieldset @if($own && $errors->has('color_token')) aria-describedby="color-{{ $key }}-error" @endif>
                        <legend class="text-sm font-semibold">Color</legend>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($colors as $color)
                                <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-full border border-borde px-3 text-sm has-[:checked]:border-primario has-[:checked]:ring-2 has-[:checked]:ring-primario">
                                    <input type="radio" name="color_token" value="{{ $color->value }}" @checked($selectedColor === $color->value)>
                                    <span class="inline-block size-4 rounded-full border {{ $color->classes() }}" aria-hidden="true"></span>
                                    <span>{{ $color->label() }}</span>
                                </label>
                            @endforeach
                        </div>
                        @if($own && $errors->has('color_token'))
                            <p id="color-{{ $key }}-error" class="mt-1 text-sm font-medium text-salud-rojo">{{ $errors->first('color_token') }}</p>
                        @endif
                    </fieldset>

                    <button type="submit"
                            class="inline-flex min-h-11 items-center justify-center rounded-full bg-primario px-5 py-2 text-sm font-semibold text-white hover:bg-primario-hover">
                        Guardar {{ $setting->status()->defaultLabel() }}
                    </button>
                </form>
            </section>
        @endforeach
    </div>
@endsection
