@extends('layouts.app')

@section('titulo', 'Estados de proyecto')
@section('migas', 'Configuración / Estados de proyecto')
@section('encabezado', 'Estados de proyecto')

@section('contenido')
    <div class="space-y-6">
        <section aria-label="Cómo funcionan los estados" class="flex items-start gap-3 rounded-tarjeta border border-borde bg-primario-suave/65 px-5 py-4 sm:px-6">
            <span class="mt-0.5 flex size-10 shrink-0 items-center justify-center rounded-xl bg-superficie text-primario shadow-2xs" aria-hidden="true">
                <x-icon name="tag" size="size-5" />
            </span>
            <p class="max-w-3xl text-sm leading-relaxed text-texto">
                Puedes cambiar cómo se ve cada estado: nombre, descripción y color. Lo que permite cada estado no cambia.
                Los colores de la lista mantienen el contraste con el texto y el estado siempre se muestra con su nombre.
            </p>
        </section>

        <div class="grid gap-5 lg:grid-cols-2">
            @foreach ($statuses as $key => $setting)
                @php
                    $own = old('_status') === $key;
                    $fieldClasses = 'mt-1.5 block min-h-12 w-full rounded-xl border bg-superficie px-3.5 py-2 text-base text-texto transition';
                    $border = fn (string $field): string => $own && $errors->has($field) ? 'border-salud-rojo' : 'border-texto-secundario/65';
                    $selectedColor = $own ? old('color_token') : $setting->color_token;
                @endphp
                <section aria-labelledby="estado-{{ $key }}" class="anim-stagger overflow-hidden rounded-tarjeta border border-borde bg-superficie shadow-2xs" style="--stagger: {{ $loop->index }};">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-borde bg-fondo/70 px-5 py-3.5">
                        <h2 id="estado-{{ $key }}" class="text-base font-bold text-texto">{{ $setting->status()->defaultLabel() }}</h2>
                        <span class="inline-flex items-center gap-2 text-sm text-texto-secundario">
                            Vista previa: <x-status-badge :setting="$setting" />
                        </span>
                    </div>

                    <form method="POST" action="{{ route('statuses.update', $key) }}" class="space-y-4 p-5" novalidate>
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_status" value="{{ $key }}">

                        <div>
                            <label for="label-{{ $key }}" class="block text-sm font-semibold text-texto">Nombre visible</label>
                            <input id="label-{{ $key }}" name="label" type="text" required minlength="2" maxlength="40"
                                   value="{{ $own ? old('label') : $setting->label }}"
                                   @if($own && $errors->has('label')) aria-invalid="true" aria-describedby="label-{{ $key }}-error" @endif
                                   class="{{ $fieldClasses }} {{ $border('label') }}">
                            @if($own && $errors->has('label'))
                                <p id="label-{{ $key }}-error" class="mt-1.5 flex items-center gap-1.5 text-sm font-medium text-salud-rojo"><x-icon name="x-circle" size="size-4" />{{ $errors->first('label') }}</p>
                            @endif
                        </div>

                        <div>
                            <label for="description-{{ $key }}" class="block text-sm font-semibold text-texto">Descripción</label>
                            <input id="description-{{ $key }}" name="description" type="text" maxlength="200"
                                   value="{{ $own ? old('description') : $setting->description }}"
                                   class="{{ $fieldClasses }} {{ $border('description') }}">
                        </div>

                        <fieldset @if($own && $errors->has('color_token')) aria-describedby="color-{{ $key }}-error" @endif>
                            <legend class="text-sm font-semibold text-texto">Color</legend>
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach ($colors as $color)
                                    <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-full border border-borde bg-superficie px-3 text-sm font-medium text-texto transition hover:border-primario/50 has-[:checked]:border-primario has-[:checked]:bg-primario-suave has-[:checked]:ring-2 has-[:checked]:ring-primario has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-primario">
                                        <input type="radio" name="color_token" value="{{ $color->value }}" @checked($selectedColor === $color->value) class="sr-only">
                                        <span class="inline-block size-5 rounded-full border-2 {{ $color->classes() }}" aria-hidden="true"></span>
                                        <span>{{ $color->label() }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @if($own && $errors->has('color_token'))
                                <p id="color-{{ $key }}-error" class="mt-1.5 flex items-center gap-1.5 text-sm font-medium text-salud-rojo"><x-icon name="x-circle" size="size-4" />{{ $errors->first('color_token') }}</p>
                            @endif
                        </fieldset>

                        <div class="flex justify-end border-t border-borde pt-4">
                            <button type="submit"
                                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-full bg-primario px-5 py-2 text-sm font-semibold text-white transition hover:bg-primario-hover active:scale-[0.985]">
                                <x-icon name="check" size="size-4" />
                                <span>Guardar {{ $setting->status()->defaultLabel() }}</span>
                            </button>
                        </div>
                    </form>
                </section>
            @endforeach
        </div>
    </div>
@endsection
