{{-- Contenedor estándar de un widget del CMI (guía de diseño §6). Preparado para personalización en la spec 010. --}}
@props(['widget', 'subtitle' => null])

@php
    $headingId = 'widget-'.$widget->id;
@endphp

<section
    data-cmi-widget="{{ $widget->id }}"
    data-cmi-scope="{{ $widget->scope }}"
    aria-labelledby="{{ $headingId }}"
    {{ $attributes->merge(['class' => 'flex flex-col rounded-tarjeta border border-borde bg-superficie p-5 '.$widget->gridSpanClasses()]) }}
>
    <header class="flex items-start justify-between gap-3">
        <div>
            <h2 id="{{ $headingId }}" class="text-sm font-semibold text-texto-secundario">{{ $widget->title }}</h2>
            @if ($subtitle)
                <p class="mt-0.5 text-xs text-texto-secundario">{{ $subtitle }}</p>
            @endif
        </div>
        @isset($headerAction)
            <div class="shrink-0">{{ $headerAction }}</div>
        @endisset
    </header>

    <div class="mt-3 flex-1">
        {{ $slot }}
    </div>
</section>
