{{-- Insignia de semáforo de salud (guía de diseño §4): siempre combina color, icono y etiqueta obligatoria. --}}
@props(['health', 'size' => 'sm'])

@php
    $padding = $size === 'lg' ? 'px-4 py-1.5 text-sm' : 'px-3 py-1 text-xs';
    $iconSize = $size === 'lg' ? 'size-4' : 'size-3.5';
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full border font-semibold '.$padding.' '.$health->badgeClasses()]) }}>
    <x-icon :name="$health->icon()" :size="$iconSize" />
    <span>{{ $health->label() }}</span>
</span>
