@props(['scope', 'baseUrl', 'layoutData', 'currentFilters' => []])

<section aria-labelledby="vistas-guardadas-{{ $scope }}"
         class="mb-4 rounded-tarjeta border border-borde bg-superficie px-5 py-3">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <h2 id="vistas-guardadas-{{ $scope }}" class="text-xs font-bold uppercase tracking-wide text-texto-secundario">
                Vistas guardadas:
            </h2>
            <a href="{{ $baseUrl }}"
               @if ($layoutData['active_view_id'] === null) aria-current="page" @endif
               class="inline-flex min-h-11 items-center rounded-full border px-4 text-xs font-semibold no-underline transition {{ $layoutData['active_view_id'] === null ? 'border-primario bg-primario-suave text-primario' : 'border-borde bg-fondo text-texto hover:bg-primario-suave/50' }}">
                Vista activa
            </a>
            @foreach ($layoutData['saved_views'] as $view)
                @php
                    $viewQuery = array_merge($view['filters'] ?? [], ['vista' => $view['id']]);
                    $isActive = $layoutData['active_view_id'] === $view['id'];
                @endphp
                <div class="inline-flex items-center gap-1 rounded-full border {{ $isActive ? 'border-primario bg-primario-suave' : 'border-borde bg-fondo' }} pl-3 pr-1 py-0.5">
                    <a href="{{ $baseUrl.'?'.http_build_query($viewQuery) }}"
                       @if ($isActive) aria-current="page" @endif
                       class="inline-flex min-h-10 items-center px-1 text-xs font-semibold no-underline {{ $isActive ? 'text-primario' : 'text-texto' }}">
                        {{ $view['name'] }}
                    </a>
                    <form method="POST"
                          action="{{ route('scorecards.views.destroy', ['scope' => $scope, 'viewId' => $view['id']]) }}"
                          data-cmi-confirm="¿Eliminar la vista guardada «{{ $view['name'] }}»? Esta acción no afecta a los datos de los proyectos.">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="return_url" value="{{ $baseUrl }}">
                        <button type="submit"
                                aria-label="Eliminar vista {{ $view['name'] }}"
                                class="inline-flex size-9 items-center justify-center rounded-full text-texto-secundario transition hover:bg-salud-rojo-fondo hover:text-salud-rojo">
                            <x-icon name="x" size="size-3.5" />
                        </button>
                    </form>
                </div>
            @endforeach
        </div>

        <form method="POST"
              action="{{ route('scorecards.views.store', $scope) }}"
              class="flex flex-wrap items-center gap-2">
            @csrf
            <input type="hidden" name="return_url" value="{{ request()->fullUrl() }}">
            @foreach ($currentFilters as $fk => $fv)
                <input type="hidden" name="filters[{{ $fk }}]" value="{{ $fv }}">
            @endforeach
            @foreach ($layoutData['widgets'] as $index => $resolved)
                <input type="hidden" name="widgets[{{ $index }}][id]" value="{{ $resolved->id() }}">
                <input type="hidden" name="widgets[{{ $index }}][visible]" value="{{ $resolved->visible ? 1 : 0 }}">
                <input type="hidden" name="widgets[{{ $index }}][span]" value="{{ $resolved->span }}">
                <input type="hidden" name="widgets[{{ $index }}][order]" value="{{ $resolved->order }}">
            @endforeach

            <label for="save-view-name-{{ $scope }}" class="sr-only">Nombre de nueva vista</label>
            <input id="save-view-name-{{ $scope }}"
                   name="name"
                   type="text"
                   maxlength="60"
                   required
                   placeholder="Nombre de vista (con filtros)"
                   class="min-h-11 rounded-full border border-borde bg-fondo px-3.5 py-2 text-xs text-texto">
            <button type="submit"
                    class="inline-flex min-h-11 items-center rounded-full bg-primario px-4 text-xs font-semibold text-white transition hover:bg-primario-hover">
                Guardar vista
            </button>
        </form>
    </div>
</section>
