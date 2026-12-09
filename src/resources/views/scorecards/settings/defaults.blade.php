@extends('layouts.app')

@section('titulo', 'Diseños predeterminados por rol del CMI')
@section('migas', 'Configuración / Diseños por rol CMI')
@section('encabezado', 'Diseños predeterminados por rol del CMI')

@section('acciones')
    <a href="{{ route('scorecards.portfolio') }}"
       class="inline-flex min-h-11 items-center gap-2 rounded-full border border-texto-secundario bg-superficie px-4 py-2 text-sm font-semibold text-texto no-underline transition hover:bg-fondo">
        <x-icon name="bar-chart" size="size-4" />
        <span>Ver CMI del portafolio</span>
    </a>
@endsection

@section('contenido')
    @if (session('status'))
        <output class="mb-6 block rounded-tarjeta border border-salud-verde/30 bg-salud-verde-fondo px-5 py-3 text-sm font-medium text-salud-verde">
            {{ session('status') }}
        </output>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-6 rounded-tarjeta border border-salud-rojo/30 bg-salud-rojo-fondo px-5 py-3 text-sm text-salud-rojo">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="space-y-6">
        @foreach ($configurations as $cfgIndex => $cfg)
            @php
                $scope = $cfg['scope'];
                $role = $cfg['role'];
                $default = $cfg['default'];
                $mandatoryIds = $default->mandatory_widget_ids ?? [];
                $layoutById = [];
                foreach ($default->layout ?? [] as $row) {
                    $layoutById[$row['id']] = $row;
                }
                $announcerId = 'defaults-announcer-'.$cfgIndex;
            @endphp

            <section aria-labelledby="cfg-title-{{ $cfgIndex }}"
                     class="overflow-hidden rounded-tarjeta border border-borde bg-superficie">
                <header class="flex flex-wrap items-start justify-between gap-3 border-b border-borde bg-fondo/60 px-6 py-4">
                    <div class="min-w-0">
                        <h2 id="cfg-title-{{ $cfgIndex }}" class="text-lg font-bold text-texto">{{ $cfg['title'] }}</h2>
                        <p class="mt-1 text-sm text-texto-secundario">
                            Define el orden, visibilidad inicial, tamaño y los indicadores obligatorios que los usuarios de este rol no podrán ocultar.
                        </p>
                    </div>
                    <span class="inline-flex shrink-0 items-center rounded-full bg-primario/10 px-3 py-1 text-sm font-semibold text-primario">
                        {{ count($cfg['catalog']) }} indicadores · {{ count($mandatoryIds) }} obligatorios
                    </span>
                </header>

                <output id="{{ $announcerId }}" aria-live="polite" class="sr-only"></output>

                <form method="POST"
                      action="{{ route('cmi-defaults.update', ['scope' => $scope, 'role' => $role->value]) }}"
                      class="space-y-3 px-6 py-5">
                    @csrf
                    @method('PUT')

                    <ul data-cmi-sortable-list data-announcer-id="{{ $announcerId }}" class="space-y-2">
                        @foreach ($cfg['catalog'] as $idx => $widget)
                            @php
                                $saved = $layoutById[$widget->id] ?? ['visible' => true, 'span' => $widget->span, 'order' => $widget->order];
                                $isMandatory = in_array($widget->id, $mandatoryIds, true);
                            @endphp
                            <li data-widget-item
                                data-widget-title="{{ $widget->title }}"
                                draggable="true"
                                class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-borde bg-fondo/50 px-4 py-3 text-sm transition hover:bg-fondo">
                                <input type="hidden" name="widgets[{{ $idx }}][id]" value="{{ $widget->id }}">
                                <input type="hidden" name="widgets[{{ $idx }}][order]" value="{{ $saved['order'] }}" data-widget-order>

                                <div class="flex flex-wrap items-center gap-4">
                                    <span class="font-semibold text-texto">{{ $widget->title }}</span>
                                    <input type="hidden" name="widgets[{{ $idx }}][visible]" value="0">
                                    <label class="inline-flex items-center gap-1.5 text-sm text-texto">
                                        <input type="checkbox"
                                               name="widgets[{{ $idx }}][visible]"
                                               value="1"
                                               @checked($saved['visible'] || $isMandatory)
                                               class="size-5 rounded border-texto-secundario text-primario">
                                        <span>Visible por defecto</span>
                                    </label>
                                    <label class="inline-flex items-center gap-1.5 text-sm font-semibold text-primario">
                                        <input type="checkbox"
                                               name="mandatory_widget_ids[]"
                                               value="{{ $widget->id }}"
                                               @checked($isMandatory)
                                               class="size-5 rounded border-texto-secundario text-primario">
                                        <span>Fijar como obligatorio</span>
                                    </label>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <select name="widgets[{{ $idx }}][span]"
                                            aria-label="Tamaño de {{ $widget->title }}"
                                            class="min-h-11 rounded-xl border border-texto-secundario/65 bg-superficie px-3 py-1 text-sm text-texto">
                                        <option value="1" @selected((int) $saved['span'] === 1)>1 columna</option>
                                        <option value="2" @selected((int) $saved['span'] === 2)>2 columnas</option>
                                        <option value="4" @selected((int) $saved['span'] === 4)>4 columnas</option>
                                    </select>
                                    <button type="button" data-move-up aria-label="Mover antes: {{ $widget->title }}" class="inline-flex min-h-11 items-center gap-1 rounded-full border border-texto-secundario bg-superficie px-3.5 text-sm font-medium text-texto transition hover:bg-primario-suave hover:text-primario disabled:opacity-40">
                                        <x-icon name="arrow-up" size="size-3.5" />
                                        <span>Mover antes</span>
                                    </button>
                                    <button type="button" data-move-down aria-label="Mover después: {{ $widget->title }}" class="inline-flex min-h-11 items-center gap-1 rounded-full border border-texto-secundario bg-superficie px-3.5 text-sm font-medium text-texto transition hover:bg-primario-suave hover:text-primario disabled:opacity-40">
                                        <x-icon name="arrow-down" size="size-3.5" />
                                        <span>Mover después</span>
                                    </button>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    <div class="pt-2">
                        <button type="submit"
                                class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 py-2 text-sm font-semibold text-white transition hover:bg-primario-hover">
                            Guardar diseño de {{ $role->label() }}
                        </button>
                    </div>
                </form>
            </section>
        @endforeach
    </div>
@endsection
