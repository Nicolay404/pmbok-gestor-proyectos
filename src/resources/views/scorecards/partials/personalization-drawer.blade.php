@props(['scope', 'layoutData', 'returnUrl'])

@php
    $announcerId = 'cmi-layout-announcer-'.$scope;
@endphp

<details class="mb-6 rounded-tarjeta border border-borde bg-superficie px-5 py-3">
    <summary class="flex min-h-11 cursor-pointer items-center justify-between gap-2 text-sm font-bold text-texto">
        <span class="inline-flex items-center gap-2">
            <x-icon name="sliders" size="size-4" />
            <span>Personalizar tablero (mostrar, ocultar, reordenar y cambiar tamaño)</span>
        </span>
        <span class="text-xs font-normal text-texto-secundario">Arrastra o usa los botones con teclado</span>
    </summary>

    <output id="{{ $announcerId }}" aria-live="polite" class="sr-only"></output>

    <div class="mt-4 space-y-4 border-t border-borde/80 pt-4">
        <form method="POST" action="{{ route('scorecards.preferences.update', $scope) }}" class="space-y-3">
            @csrf
            @method('PUT')
            <input type="hidden" name="return_url" value="{{ $returnUrl }}">

            <ul data-cmi-sortable-list
                data-announcer-id="{{ $announcerId }}"
                class="space-y-2">
                @foreach ($layoutData['widgets'] as $index => $resolved)
                    <li data-widget-item
                        data-widget-title="{{ $resolved->title() }}"
                        draggable="true"
                        class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-borde/80 bg-fondo/60 px-4 py-2.5 text-sm">
                        <input type="hidden" name="widgets[{{ $index }}][id]" value="{{ $resolved->id() }}">
                        <input type="hidden" name="widgets[{{ $index }}][order]" value="{{ $resolved->order }}" data-widget-order>

                        <div class="flex items-center gap-3">
                            @if ($resolved->mandatory)
                                <input type="hidden" name="widgets[{{ $index }}][visible]" value="1">
                                <span class="inline-flex items-center gap-1 rounded-full bg-primario-suave px-2.5 py-1 text-xs font-semibold text-primario">
                                    <x-icon name="lock" size="size-3.5" />
                                    <span>Obligatorio</span>
                                </span>
                            @else
                                <input type="hidden" name="widgets[{{ $index }}][visible]" value="0">
                                <label class="inline-flex min-h-11 items-center gap-2 text-xs font-medium text-texto">
                                    <input type="checkbox"
                                           name="widgets[{{ $index }}][visible]"
                                           value="1"
                                           @checked($resolved->visible)
                                           class="size-5 rounded border-borde text-primario">
                                    <span>Visible</span>
                                </label>
                            @endif
                            <span class="font-semibold text-texto">{{ $resolved->title() }}</span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <label class="text-xs text-texto-secundario">
                                <span class="sr-only">Tamaño en columnas de {{ $resolved->title() }}</span>
                                <select name="widgets[{{ $index }}][span]"
                                        class="min-h-11 rounded-lg border border-borde bg-superficie px-2.5 py-2 text-xs text-texto">
                                    <option value="1" @selected($resolved->span === 1)>1 columna</option>
                                    <option value="2" @selected($resolved->span === 2)>2 columnas</option>
                                    <option value="4" @selected($resolved->span === 4)>4 columnas (ancho completo)</option>
                                </select>
                            </label>

                            <button type="button"
                                    data-move-up
                                    aria-label="Mover antes: {{ $resolved->title() }}"
                                    class="inline-flex min-h-11 items-center gap-1 rounded-full border border-borde bg-superficie px-3.5 text-xs font-medium text-texto transition hover:bg-primario-suave hover:text-primario disabled:opacity-40">
                                <x-icon name="arrow-up" size="size-3.5" />
                                <span>Mover antes</span>
                            </button>
                            <button type="button"
                                    data-move-down
                                    aria-label="Mover después: {{ $resolved->title() }}"
                                    class="inline-flex min-h-11 items-center gap-1 rounded-full border border-borde bg-superficie px-3.5 text-xs font-medium text-texto transition hover:bg-primario-suave hover:text-primario disabled:opacity-40">
                                <x-icon name="arrow-down" size="size-3.5" />
                                <span>Mover después</span>
                            </button>
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                <button type="submit"
                        class="inline-flex min-h-11 items-center gap-2 rounded-full bg-primario px-5 py-2 text-sm font-semibold text-white transition hover:bg-primario-hover">
                    <span>Guardar diseño</span>
                </button>
            </div>
        </form>

        <form method="POST"
              action="{{ route('scorecards.preferences.reset', $scope) }}"
              data-cmi-confirm="¿Restablecer el tablero al diseño predeterminado de tu rol? Se perderá el orden y tamaño personalizado actual."
              class="border-t border-borde/60 pt-3">
            @csrf
            <input type="hidden" name="return_url" value="{{ $returnUrl }}">
            <button type="submit"
                    class="inline-flex min-h-11 items-center gap-2 rounded-full border border-borde bg-fondo px-4 py-2 text-xs font-semibold text-texto transition hover:bg-primario-suave hover:text-primario">
                <span>Restablecer diseño predeterminado del rol</span>
            </button>
        </form>
    </div>
</details>
