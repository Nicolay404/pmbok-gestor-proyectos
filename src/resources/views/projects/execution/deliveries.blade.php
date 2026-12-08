@extends('layouts.app')

@php
    use App\Enums\DeliveryStatus;

    $statusSetting = $statuses[$project->status->value];
    $action = 'inline-flex min-h-9 items-center rounded-full border border-borde bg-superficie px-2.5 text-xs font-medium text-texto no-underline hover:bg-fondo';
    $eventLabels = ['presented' => 'Presentado', 'accepted' => 'Aceptado', 'rejected' => 'Rechazado', 'returned' => 'Devuelto a trabajo'];
@endphp

@section('titulo', $project->name.' | Entregables')
@section('migas', 'Portafolio / '.$project->name.' / Ejecución / Entregables')
@section('encabezado', $project->name)

@section('acciones')
    <x-status-badge :setting="$statusSetting" />
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="execution" />
        <x-execution-nav :project="$project" active="deliveries" />

        @if($beforeExecution)
            <div class="flex items-start gap-3 rounded-tarjeta border border-borde bg-fondo/60 p-4 text-sm text-texto-secundario">
                <x-icon name="lock" size="size-5" class="mt-0.5" />
                <p>Los entregables se habilitan al llegar a Ejecución. Fase actual: <strong>{{ $project->current_phase->label() }}</strong>.</p>
            </div>
        @elseif(! $editable)
            <div class="flex items-start gap-3 rounded-tarjeta border border-salud-ambar bg-salud-ambar-fondo p-4 text-sm text-salud-ambar">
                <x-icon name="lock" size="size-5" class="mt-0.5" />
                <p>Los entregables están en solo lectura (fase {{ $project->current_phase->label() }}, proyecto {{ $statusSetting->label }}).</p>
            </div>
        @endif

        <section aria-labelledby="entregables-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <h2 id="entregables-titulo" class="text-xl font-bold text-texto">Entregables y aceptación del cliente</h2>
            <p class="mt-1 max-w-prose text-sm text-texto-secundario">Cada paquete de trabajo y cada elemento del backlog con tareas es un entregable. Se presenta cuando todas sus tareas están hechas y el cliente lo acepta o lo rechaza con un motivo.</p>

            @if($items === [])
                <div class="mt-6 rounded-tarjeta border border-dashed border-borde bg-fondo/40 p-8 text-center">
                    <x-icon name="tag" size="size-8" class="mx-auto text-texto-secundario" />
                    <p class="mt-3 font-semibold text-texto">Todavía no hay entregables</p>
                    <p class="mt-1 text-sm text-texto-secundario">Aparecen cuando una tarea se vincula a un paquete de trabajo o a un elemento del backlog.</p>
                </div>
            @else
                <ul class="mt-5 space-y-4">
                    @foreach ($items as $index => $row)
                        <li class="rounded-tarjeta border border-borde p-4" aria-labelledby="entrega-{{ $index }}">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h3 id="entrega-{{ $index }}" class="font-semibold text-texto">{{ $row['label'] }}</h3>
                                    <p class="mt-1 inline-flex items-center gap-1 text-sm font-medium">
                                        <x-icon :name="$row['status']->icon()" size="size-4" /><span>{{ $row['status']->label() }}</span>
                                    </p>
                                </div>
                                @if($editable)
                                    <div class="flex flex-wrap gap-2">
                                        @if($row['status'] === DeliveryStatus::InProgress && $row['missing'] === [])
                                            <form method="POST" action="{{ route('deliveries.present', [$project, $row['id']]) }}">
                                                @csrf
                                                <button type="submit" class="{{ $action }} min-h-11 px-4 text-sm">Presentar<span class="sr-only"> {{ $row['label'] }}</span></button>
                                            </form>
                                        @elseif($row['status'] === DeliveryStatus::Presented)
                                            <a href="{{ route('deliveries.index', [$project, 'entrega' => $row['id']]) }}" class="{{ $action }} min-h-11 px-4 text-sm">Registrar decisión<span class="sr-only"> de {{ $row['label'] }}</span></a>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <p class="mt-3 text-sm text-texto-secundario">
                                {{ count($row['tasks']) - count($row['missing']) }} de {{ count($row['tasks']) }} tareas hechas.
                                @if($row['missing'] !== [])
                                    Faltan: {{ collect($row['missing'])->pluck('name')->implode(', ') }}.
                                @endif
                            </p>

                            @if($row['criteria'] !== [])
                                <div class="mt-3">
                                    <h4 class="text-sm font-semibold text-texto">Criterios de calidad y de aceptación</h4>
                                    <ul class="mt-1 list-inside list-disc text-sm text-texto-secundario">
                                        @foreach ($row['criteria'] as $criterion)
                                            <li>{{ $criterion }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            @if($row['history'] !== [])
                                <div class="mt-3">
                                    <h4 class="text-sm font-semibold text-texto">Historial</h4>
                                    <ol class="mt-1 space-y-1 text-sm text-texto-secundario">
                                        @foreach ($row['history'] as $event)
                                            <li>
                                                <time datetime="{{ $event['on'] }}">{{ \Illuminate\Support\Carbon::parse($event['on'])->format('d/m/Y') }}</time>:
                                                <strong class="text-texto">{{ $eventLabels[$event['kind']] ?? $event['kind'] }}</strong>
                                                @if(($event['stakeholder']['name'] ?? null) !== null) por {{ $event['stakeholder']['name'] }} @endif
                                                @if(($event['reason'] ?? null) !== null) ({{ $event['reason'] }}) @endif
                                            </li>
                                        @endforeach
                                    </ol>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    @if($editable && $deciding !== null && $deciding['status'] === DeliveryStatus::Presented)
        @include('projects.execution.partials.decision-dialog', ['delivery' => $deciding, 'dialogId' => 'dlg-decision', 'open' => true])
    @endif
@endsection
