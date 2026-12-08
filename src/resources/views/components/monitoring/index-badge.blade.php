{{-- Semáforo accesible para índices EVM (CPI, SPI o salud general). Siempre incluye etiqueta e icono. --}}
@props(['status' => null])

@if($status instanceof \App\Enums\HealthStatus)
    <x-cmi.health-badge :health="$status" />
@else
    <span class="inline-flex items-center gap-1.5 rounded-full border border-borde bg-fondo px-2.5 py-0.5 text-xs font-semibold text-texto-secundario">
        <x-icon name="circle" size="size-3.5" />
        <span>Sin datos</span>
    </span>
@endif
