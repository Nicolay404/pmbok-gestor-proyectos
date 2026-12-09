@extends('layouts.app')

@section('titulo', 'Bitácora de auditoría')
@section('migas', 'Inicio / Auditoría')
@section('encabezado', 'Bitácora de auditoría')

@section('contenido')
    <search aria-label="Filtrar bitácora de auditoría">
        <form method="GET" action="{{ route('audit-logs.index') }}" class="rounded-tarjeta border border-borde bg-superficie p-5 shadow-sm">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <div>
                    <label for="actor_id" class="block text-sm font-semibold text-texto">Usuario actor</label>
                    <select id="actor_id"
                            name="actor_id"
                            class="mt-1.5 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm text-texto">
                        <option value="">Todos</option>
                        @foreach ($options['actors'] as $actor)
                            <option value="{{ $actor->getKey() }}" @selected(($filters['actor_id'] ?? '') === (string) $actor->getKey())>
                                {{ $actor->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="action" class="block text-sm font-semibold text-texto">Acción</label>
                    <select id="action"
                            name="action"
                            class="mt-1.5 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm text-texto">
                        <option value="">Todas</option>
                        @foreach ($options['actions'] as $action)
                            <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>
                                {{ $action }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="subject_type" class="block text-sm font-semibold text-texto">Entidad</label>
                    <select id="subject_type"
                            name="subject_type"
                            class="mt-1.5 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm text-texto">
                        <option value="">Todas</option>
                        @foreach ($options['subjectTypes'] as $type)
                            <option value="{{ $type }}" @selected(($filters['subject_type'] ?? '') === $type)>
                                {{ $type }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="date_from" class="block text-sm font-semibold text-texto">Desde (UTC)</label>
                    <input id="date_from"
                           name="date_from"
                           type="date"
                           value="{{ old('date_from', $filters['date_from'] ?? '') }}"
                           @error('date_from') aria-invalid="true" aria-describedby="date-from-error" @enderror
                           class="mt-1.5 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 font-mono text-sm text-texto">
                    @error('date_from')
                        <p id="date-from-error" role="alert" class="mt-1 text-sm font-medium text-salud-rojo">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="date_to" class="block text-sm font-semibold text-texto">Hasta (UTC)</label>
                    <input id="date_to"
                           name="date_to"
                           type="date"
                           value="{{ old('date_to', $filters['date_to'] ?? '') }}"
                           @error('date_to') aria-invalid="true" aria-describedby="date-to-error" @enderror
                           class="mt-1.5 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 font-mono text-sm text-texto">
                    @error('date_to')
                        <p id="date-to-error" role="alert" class="mt-1 text-sm font-medium text-salud-rojo">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-3">
                <button type="submit"
                        class="inline-flex min-h-11 items-center justify-center rounded-full bg-primario px-5 py-2 text-sm font-semibold text-white hover:bg-primario-hover">
                    Aplicar filtros
                </button>
                <a href="{{ route('audit-logs.index') }}"
                   class="inline-flex min-h-11 items-center justify-center rounded-full border border-texto-secundario bg-superficie px-5 py-2 text-sm font-medium text-texto hover:bg-fondo">
                    Limpiar filtros
                </a>
            </div>
        </form>
    </search>

    <section aria-labelledby="titulo-tabla-auditoria" class="mt-6 overflow-hidden rounded-tarjeta border border-borde bg-superficie shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-borde bg-fondo/60 px-5 py-4">
            <h2 id="titulo-tabla-auditoria" class="text-base font-bold text-texto">
                Registro inmutable (<span class="font-mono">{{ $entries->total() }}</span>)
            </h2>
            <p class="inline-flex items-center gap-1.5 text-sm text-texto-secundario"><x-icon name="shield" size="size-4" />Solo anexado: ningún rol puede editar ni borrar entradas.</p>
        </div>

        @if ($entries->isEmpty())
            <div class="p-8 text-center">
                <p class="text-base font-semibold text-texto">No existen registros de auditoría para los filtros seleccionados.</p>
                <p class="mt-1 text-sm text-texto-secundario">Limpia los filtros para consultar el historial completo.</p>
                <a href="{{ route('audit-logs.index') }}"
                   class="mt-4 inline-flex min-h-11 items-center justify-center rounded-full border border-texto-secundario px-5 py-2 text-sm font-medium text-texto hover:bg-fondo">
                    Ver historial completo
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <caption class="sr-only">Bitácora de auditoría, de la más reciente a la más antigua</caption>
                    <thead class="sticky top-0 border-b border-borde bg-fondo text-texto-secundario">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-semibold">Fecha y hora (UTC)</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Actor</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Acción</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Entidad</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Detalle</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-borde">
                        @foreach ($entries as $entry)
                            <tr class="transition hover:bg-fondo/60">
                                <td class="whitespace-nowrap px-5 py-3.5 font-mono text-sm text-texto-secundario">
                                    {{ $entry->occurred_at->utc()->format('Y-m-d H:i:s') }}
                                </td>
                                <td class="px-5 py-3.5">
                                    @if (is_array($entry->actor))
                                        <span class="block font-medium text-texto">{{ $entry->actor['name'] ?? 'Desconocido' }}</span>
                                        <span class="block font-mono text-sm text-texto-secundario">{{ $entry->actor['email'] ?? '' }}</span>
                                    @else
                                        <span class="text-sm text-texto-secundario">Sistema / no autenticado</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center rounded-full bg-primario-suave px-3 py-1 font-mono text-sm font-semibold text-primario">
                                        {{ $entry->action }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-sm text-texto-secundario">
                                    <span class="font-semibold text-texto">{{ $entry->subject_type }}</span>
                                    <span class="block font-mono">{{ $entry->subject_id }}</span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('audit-logs.show', $entry) }}"
                                       class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-3.5 py-1.5 text-sm font-semibold text-texto hover:bg-fondo">
                                        Ver cambios
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($entries->hasPages())
                <div class="border-t border-borde px-5 py-4">
                    {{ $entries->links() }}
                </div>
            @endif
        @endif
    </section>
@endsection
