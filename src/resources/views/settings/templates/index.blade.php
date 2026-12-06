@extends('layouts.app')

@section('titulo', 'Plantilla de entregables')
@section('migas', 'Configuración / Plantilla de entregables')
@section('encabezado', 'Plantilla de entregables')

@section('acciones')
    <a href="{{ route('templates.create') }}"
       class="inline-flex min-h-11 items-center justify-center rounded-full bg-primario px-5 py-2 text-sm font-semibold text-white no-underline hover:bg-primario-hover">
        Nuevo entregable tipo
    </a>
@endsection

@section('contenido')
    <p class="mb-6 max-w-3xl text-sm text-texto-secundario">
        Cada proyecto nuevo recibe una copia de los entregables activos. Cambiar la plantilla no modifica los proyectos ya creados.
        Los obligatorios deben completarse para registrar la aprobación de la fase.
    </p>

    <div class="space-y-6">
        @foreach ($phases as $phase)
            @php($items = $templates->get($phase->value, collect()))
            <section aria-labelledby="fase-{{ $phase->value }}" class="rounded-tarjeta border {{ $phase->surfaceClasses() }}">
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                    <h2 id="fase-{{ $phase->value }}" class="text-base font-bold">{{ $phase->label() }}</h2>
                    <span class="text-sm text-texto-secundario">
                        {{ $items->where('active', true)->where('mandatory', true)->count() }} obligatorios activos
                    </span>
                </div>

                @if($items->isEmpty())
                    <p class="border-t border-borde bg-superficie px-5 py-4 text-sm text-texto-secundario">Esta fase no tiene entregables tipo.</p>
                @else
                    <div class="overflow-x-auto border-t border-borde bg-superficie">
                        <table class="w-full min-w-[640px] border-collapse text-left text-sm">
                            <caption class="sr-only">Entregables tipo de {{ $phase->label() }}</caption>
                            <thead class="text-xs uppercase tracking-wide text-texto-secundario">
                                <tr class="border-b border-borde">
                                    <th scope="col" class="px-5 py-3 font-semibold">Entregable</th>
                                    <th scope="col" class="px-5 py-3 font-semibold">Dominios PMBOK 7</th>
                                    <th scope="col" class="px-5 py-3 font-semibold">Tipo</th>
                                    <th scope="col" class="px-5 py-3 font-semibold">Estado</th>
                                    <th scope="col" class="px-5 py-3 font-semibold"><span class="sr-only">Acciones</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($items as $template)
                                    <tr class="border-b border-borde last:border-b-0 {{ $template->active ? '' : 'text-texto-secundario' }}">
                                        <td class="px-5 py-3">
                                            <span class="font-medium">{{ $template->name }}</span>
                                            <span class="block font-mono text-xs text-texto-secundario">{{ $template->key }}</span>
                                        </td>
                                        <td class="px-5 py-3">
                                            {{ implode(', ', array_map(fn ($domain) => $domain->label(), $template->domainEnums())) }}
                                        </td>
                                        <td class="px-5 py-3">{{ $template->mandatory ? 'Obligatorio' : 'Opcional' }}</td>
                                        <td class="px-5 py-3">{{ $template->active ? 'Activo' : 'Inactivo' }}</td>
                                        <td class="px-5 py-3 text-right">
                                            <a href="{{ route('templates.edit', $template) }}" class="inline-flex min-h-11 items-center font-medium">
                                                Editar<span class="sr-only"> {{ $template->name }}</span>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endforeach
    </div>
@endsection
