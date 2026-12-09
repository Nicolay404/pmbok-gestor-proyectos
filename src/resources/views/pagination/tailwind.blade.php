{{-- Paginación accesible en español con los tokens de context/design/design-guidelines.md (spec 012). --}}
@if ($paginator->hasPages())
    @php
        $base = 'inline-flex min-h-11 min-w-11 items-center justify-center rounded-full border px-4 py-2 text-sm font-medium';
        $link = $base.' border-texto-secundario bg-superficie text-texto hover:bg-fondo';
        $actual = $base.' border-primario bg-primario font-semibold text-white';
        $off = $base.' border-borde bg-fondo text-texto-secundario';
    @endphp
    <nav aria-label="Paginación" class="flex flex-col items-center gap-3 sm:flex-row sm:justify-between">
        <p class="text-sm text-texto-secundario">
            Mostrando {{ $paginator->firstItem() }} a {{ $paginator->lastItem() }} de {{ $paginator->total() }} resultados
        </p>

        <ul class="flex flex-wrap items-center gap-2">
            <li>
                @if ($paginator->onFirstPage())
                    <span role="link" aria-disabled="true" class="{{ $off }}">Anterior</span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $link }}">Anterior</a>
                @endif
            </li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="px-1 text-texto-secundario" aria-hidden="true">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="{{ $actual }}"><span class="sr-only">Página </span>{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="{{ $link }}"><span class="sr-only">Ir a la página </span>{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $link }}">Siguiente</a>
                @else
                    <span role="link" aria-disabled="true" class="{{ $off }}">Siguiente</span>
                @endif
            </li>
        </ul>
    </nav>
@endif
