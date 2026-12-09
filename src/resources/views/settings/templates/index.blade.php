@extends('layouts.app')

@php
    $all = $templates->flatten();
    $totalCount = $all->count();
    $activeMandatory = $all->where('active', true)->where('mandatory', true)->count();
    $inactiveCount = $all->where('active', false)->count();

    $accents = [
        'initiation' => 'bg-fase-inicio',
        'planning' => 'bg-fase-planificacion',
        'execution' => 'bg-fase-ejecucion',
        'monitoring_control' => 'bg-fase-seguimiento',
        'closing' => 'bg-fase-cierre',
    ];
@endphp

@section('titulo', 'Plantilla de entregables')
@section('migas', 'Configuración / Plantilla de entregables')
@section('encabezado', 'Plantilla de entregables')

@section('acciones')
    <a href="{{ route('templates.create') }}"
       class="inline-flex min-h-11 items-center justify-center gap-2 rounded-full bg-primario px-5 py-2 text-sm font-semibold text-white no-underline transition hover:bg-primario-hover active:scale-[0.985]">
        <x-icon name="plus" size="size-4" />
        <span>Nuevo entregable tipo</span>
    </a>
@endsection

@section('contenido')
    <div class="space-y-6">
        {{-- Resumen y salto rápido a cada fase --}}
        <section aria-label="Resumen de la plantilla" class="overflow-hidden rounded-tarjeta border border-borde bg-superficie shadow-2xs">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-borde bg-primario-suave/65 px-5 py-4 sm:px-6">
                <div class="flex max-w-3xl items-start gap-3">
                    <span class="mt-0.5 flex size-10 shrink-0 items-center justify-center rounded-xl bg-superficie text-primario shadow-2xs" aria-hidden="true">
                        <x-icon name="clipboard" size="size-5" />
                    </span>
                    <p class="text-sm leading-relaxed text-texto">
                        Cada proyecto nuevo recibe una copia de los entregables activos. Cambiar la plantilla no modifica los proyectos ya creados.
                        Los obligatorios deben completarse para registrar la aprobación de la fase.
                    </p>
                </div>

                <ul class="flex flex-wrap items-center gap-2" aria-label="Totales de la plantilla">
                    <li class="inline-flex items-center gap-1.5 rounded-full border border-borde bg-superficie px-3 py-1 text-sm font-medium text-texto-secundario">
                        <strong class="font-mono text-texto">{{ $totalCount }}</strong> entregables tipo
                    </li>
                    <li class="inline-flex items-center gap-1.5 rounded-full border border-primario/30 bg-superficie px-3 py-1 text-sm font-medium text-primario">
                        <strong class="font-mono">{{ $activeMandatory }}</strong> obligatorios activos
                    </li>
                    @if($inactiveCount > 0)
                        <li class="inline-flex items-center gap-1.5 rounded-full border border-borde bg-superficie px-3 py-1 text-sm font-medium text-texto-secundario">
                            <strong class="font-mono text-texto">{{ $inactiveCount }}</strong> {{ $inactiveCount === 1 ? 'inactivo' : 'inactivos' }}
                        </li>
                    @endif
                </ul>
            </div>

            <nav aria-label="Ir a una fase" class="flex flex-wrap items-center gap-2 px-5 py-3 sm:px-6">
                <span class="mr-1 text-sm font-semibold text-texto-secundario">Ir a:</span>
                @foreach ($phases as $phase)
                    <a href="#fase-{{ $phase->value }}"
                       class="inline-flex min-h-11 items-center gap-2 rounded-full border border-borde bg-superficie px-3.5 text-sm font-medium text-texto no-underline transition hover:border-primario/40 hover:bg-fondo">
                        <span class="size-2 rounded-full {{ $accents[$phase->value] ?? 'bg-primario' }}" aria-hidden="true"></span>
                        <span>{{ $phase->label() }}</span>
                        <span class="rounded-full bg-fondo px-2 py-0.5 font-mono text-sm font-semibold text-texto-secundario">{{ $templates->get($phase->value, collect())->count() }}</span>
                    </a>
                @endforeach
            </nav>
        </section>

        {{-- Una sección plegable por fase, como los grupos de una lista de trabajo --}}
        @foreach ($phases as $phase)
            @php($items = $templates->get($phase->value, collect()))
            @php($mandatoryActive = $items->where('active', true)->where('mandatory', true)->count())
            <section aria-labelledby="fase-{{ $phase->value }}" class="scroll-mt-4">
                <details open class="group overflow-hidden rounded-tarjeta border border-borde bg-superficie shadow-2xs">
                    <summary class="flex min-h-14 cursor-pointer list-none flex-wrap items-center justify-between gap-3 px-4 py-3 transition hover:bg-fondo sm:px-5 [&::-webkit-details-marker]:hidden">
                        <span class="flex items-center gap-3">
                            <x-icon name="chevron-right" size="size-4" class="shrink-0 text-texto-secundario transition-transform duration-200 group-open:rotate-90" />
                            <span class="h-6 w-1.5 shrink-0 rounded-full {{ $accents[$phase->value] ?? 'bg-primario' }}" aria-hidden="true"></span>
                            <h2 id="fase-{{ $phase->value }}" class="text-base font-bold text-texto">{{ $phase->label() }}</h2>
                            <span class="rounded-full bg-fondo px-2.5 py-0.5 font-mono text-sm font-semibold text-texto-secundario">{{ $items->count() }}</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-sm font-semibold {{ $phase->surfaceClasses() }}">
                            {{ $mandatoryActive }} obligatorios activos
                        </span>
                    </summary>

                    @if($items->isEmpty())
                        <div class="border-t border-borde px-5 py-8 text-center">
                            <span class="mx-auto flex size-10 items-center justify-center rounded-xl bg-fondo text-texto-secundario" aria-hidden="true">
                                <x-icon name="clipboard" size="size-5" />
                            </span>
                            <p class="mt-3 text-sm font-semibold text-texto">Esta fase no tiene entregables tipo.</p>
                            <a href="{{ route('templates.create') }}" class="mt-2 inline-flex min-h-11 items-center text-sm font-semibold text-primario underline-offset-4 hover:underline">
                                Crear el primero
                            </a>
                        </div>
                    @else
                        <div tabindex="0" role="region" aria-labelledby="fase-{{ $phase->value }}" class="table-region border-t border-borde">
                            <table class="w-full min-w-[820px] table-fixed border-collapse text-left text-sm">
                                <caption class="sr-only">Entregables tipo de {{ $phase->label() }}</caption>
                                <colgroup>
                                    <col class="w-[34%]"><col class="w-[26%]"><col class="w-[14%]"><col class="w-[13%]"><col class="w-[13%]">
                                </colgroup>
                                <thead class="bg-fondo/70 text-sm text-texto-secundario">
                                    <tr class="border-b border-borde">
                                        <th scope="col" class="px-5 py-2.5 font-semibold">Entregable</th>
                                        <th scope="col" class="px-5 py-2.5 font-semibold">Dominios PMBOK 7</th>
                                        <th scope="col" class="px-5 py-2.5 font-semibold">Tipo</th>
                                        <th scope="col" class="px-5 py-2.5 font-semibold">Estado</th>
                                        <th scope="col" class="px-5 py-2.5 font-semibold"><span class="sr-only">Acciones</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($items as $template)
                                        <tr class="group/row border-b border-borde transition-colors duration-150 last:border-b-0 hover:bg-primario-suave/35 focus-within:bg-primario-suave/25 {{ $template->active ? '' : 'bg-fondo/40' }}">
                                            <th scope="row" class="px-5 py-3 text-left font-normal">
                                                <div class="flex items-center gap-3">
                                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg {{ $phase->surfaceClasses() }} border-0" aria-hidden="true">
                                                        <x-icon name="clipboard" size="size-4" />
                                                    </span>
                                                    <div class="min-w-0">
                                                        <span class="block text-base font-semibold {{ $template->active ? 'text-texto' : 'text-texto-secundario' }}">{{ $template->name }}</span>
                                                        <span class="mt-0.5 inline-block rounded-md bg-fondo px-1.5 py-0.5 font-mono text-sm text-texto-secundario">{{ $template->key }}</span>
                                                    </div>
                                                </div>
                                            </th>
                                            <td class="px-5 py-3">
                                                <ul class="flex flex-wrap gap-1.5">
                                                    @foreach ($template->domainEnums() as $domain)
                                                        <li class="rounded-md border border-borde bg-superficie px-2 py-0.5 text-sm text-texto">{{ $domain->label() }}</li>
                                                    @endforeach
                                                </ul>
                                            </td>
                                            <td class="px-5 py-3">
                                                @if($template->mandatory)
                                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-primario/30 bg-primario-suave px-2.5 py-0.5 text-sm font-semibold text-primario">
                                                        <x-icon name="shield" size="size-3.5" />Obligatorio
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-borde bg-fondo px-2.5 py-0.5 text-sm font-medium text-texto-secundario">
                                                        <x-icon name="circle" size="size-3.5" />Opcional
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="px-5 py-3">
                                                @if($template->active)
                                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-salud-verde bg-salud-verde-fondo px-2.5 py-0.5 text-sm font-semibold text-salud-verde">
                                                        <x-icon name="check-circle" size="size-3.5" />Activo
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-borde bg-fondo px-2.5 py-0.5 text-sm font-semibold text-texto-secundario">
                                                        <x-icon name="pause" size="size-3.5" />Inactivo
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="px-5 py-3 text-right">
                                                <a href="{{ route('templates.edit', $template) }}"
                                                   class="inline-flex min-h-11 items-center gap-1.5 rounded-full border border-borde bg-superficie px-4 text-sm font-semibold text-primario no-underline transition duration-150 hover:border-primario hover:bg-primario hover:text-white">
                                                    <x-icon name="pencil" size="size-3.5" />
                                                    <span>Editar<span class="sr-only"> {{ $template->name }}</span></span>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </details>
            </section>
        @endforeach
    </div>
@endsection
