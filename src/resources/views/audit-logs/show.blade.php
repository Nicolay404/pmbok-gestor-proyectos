@extends('layouts.app')

@section('titulo', 'Detalle de auditoría')
@section('migas', 'Inicio / Auditoría / Detalle')
@section('encabezado', 'Detalle de registro de auditoría')

@section('acciones')
    <a href="{{ route('audit-logs.index') }}"
       class="inline-flex min-h-11 items-center justify-center rounded-full border border-texto-secundario bg-superficie px-5 py-2 text-sm font-medium text-texto hover:bg-fondo">
        Volver a la bitácora
    </a>
@endsection

@section('contenido')
    <section aria-labelledby="metadatos-evento" class="rounded-tarjeta border border-borde bg-superficie p-6">
        <h2 id="metadatos-evento" class="text-base font-bold text-texto">Resumen del evento</h2>
        <dl class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <dt class="text-xs font-semibold text-texto-secundario">Acción</dt>
                <dd class="mt-1 font-mono text-sm font-semibold text-primario">{{ $entry->action }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-texto-secundario">Fecha y hora (UTC)</dt>
                <dd class="mt-1 font-mono text-sm text-texto">{{ $entry->occurred_at->utc()->format('Y-m-d H:i:s') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-texto-secundario">Actor</dt>
                <dd class="mt-1 text-sm text-texto">
                    @if (is_array($entry->actor))
                        {{ $entry->actor['name'] ?? 'Desconocido' }}
                        <span class="block font-mono text-xs text-texto-secundario">{{ $entry->actor['email'] ?? '' }}</span>
                    @else
                        Sistema / no autenticado
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-texto-secundario">Entidad afectada</dt>
                <dd class="mt-1 text-sm text-texto">
                    {{ $entry->subject_type }}
                    <span class="block font-mono text-xs text-texto-secundario">{{ $entry->subject_id }}</span>
                </dd>
            </div>
        </dl>
    </section>

    <div class="mt-6 grid gap-6 md:grid-cols-2">
        <section aria-labelledby="valor-anterior" class="rounded-tarjeta border border-borde bg-superficie p-6">
            <h2 id="valor-anterior" class="text-base font-bold text-texto">Valor anterior</h2>
            @if ($entry->before === null)
                <p class="mt-3 text-sm text-texto-secundario">Sin estado previo (alta o evento de acceso).</p>
            @else
                <pre class="mt-3 overflow-x-auto rounded-xl bg-fondo p-4 font-mono text-xs text-texto">{{ json_encode($entry->before, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
            @endif
        </section>

        <section aria-labelledby="valor-nuevo" class="rounded-tarjeta border border-borde bg-superficie p-6">
            <h2 id="valor-nuevo" class="text-base font-bold text-texto">Valor nuevo</h2>
            @if ($entry->after === null)
                <p class="mt-3 text-sm text-texto-secundario">Sin estado posterior registrado.</p>
            @else
                <pre class="mt-3 overflow-x-auto rounded-xl bg-fondo p-4 font-mono text-xs text-texto">{{ json_encode($entry->after, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
            @endif
        </section>
    </div>
@endsection
