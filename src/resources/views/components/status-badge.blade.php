{{-- Insignia del estado del proyecto: nombre visible e icono, nunca solo color (FR-019a). --}}
@props(['setting'])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full border px-3 py-0.5 text-xs font-semibold '.$setting->color()->classes()]) }}
      title="{{ $setting->description }}">
    <span aria-hidden="true">{{ $setting->status()->icon() }}</span>
    <span>{{ $setting->label }}</span>
</span>
