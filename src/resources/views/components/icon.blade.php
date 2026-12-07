{{-- Icono SVG de trazo, decorativo: el significado siempre va en el texto que lo acompaña. Hereda el color del texto. --}}
@props(['name', 'size' => 'size-4'])

@php
    $paths = [
        'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'check-circle' => '<circle cx="12" cy="12" r="9"/><path d="M8 12.5l3 3 5-6"/>',
        'circle' => '<circle cx="12" cy="12" r="8"/>',
        'current' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3.5" fill="currentColor"/>',
        'lock' => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'play' => '<path d="M8 5.5v13l10-6.5z" fill="currentColor"/>',
        'pause' => '<path d="M9 6v12M15 6v12"/>',
        'x-circle' => '<circle cx="12" cy="12" r="9"/><path d="M9 9l6 6M15 9l-6 6"/>',
    ];
@endphp

<svg {{ $attributes->merge(['class' => 'inline-block shrink-0 '.$size]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor"
     stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $paths[$name] ?? $paths['circle'] !!}</svg>
