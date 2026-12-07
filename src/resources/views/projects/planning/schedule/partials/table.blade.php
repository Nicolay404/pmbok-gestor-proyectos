{{-- Tabla equivalente del Gantt: la misma información, más las predecesoras y los avisos (FR-009). Variables: $project, $rows, $warnings, $scopeLabels, $editable. --}}
@php
    $action = 'inline-flex min-h-9 items-center gap-1 rounded-full border border-borde bg-superficie px-2.5 text-xs font-medium text-texto no-underline hover:bg-fondo';
    $names = collect($rows)->pluck('name', 'id');
@endphp

<div data-view="tabla" class="table-region">
    <table class="w-full min-w-[860px] border-collapse text-left text-sm">
        <caption class="sr-only">Actividades e hitos del cronograma de {{ $project->name }}</caption>
        <thead>
            <tr class="border-b border-borde bg-fondo/70 text-xs font-semibold text-texto-secundario">
                <th scope="col" class="px-3 py-3">Nombre</th>
                <th scope="col" class="px-3 py-3">Tipo</th>
                <th scope="col" class="px-3 py-3">Inicio</th>
                <th scope="col" class="px-3 py-3">Fin</th>
                <th scope="col" class="px-3 py-3 text-right">Duración</th>
                <th scope="col" class="px-3 py-3">Alcance</th>
                <th scope="col" class="px-3 py-3">Predecesoras</th>
                @if($editable)
                    <th scope="col" class="px-3 py-3 text-right"><span class="sr-only">Acciones</span></th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach (collect($rows)->sortBy('order') as $row)
                <tr class="border-b border-borde align-top last:border-b-0">
                    <th scope="row" class="px-3 py-3 font-semibold text-texto">{{ $row['name'] }}</th>
                    <td class="px-3 py-3">
                        @if($row['is_milestone'])
                            <span class="inline-flex items-center gap-1"><span aria-hidden="true">◆</span><span>Hito</span></span>
                        @else
                            <span>Actividad</span>
                        @endif
                    </td>
                    <td class="px-3 py-3 font-mono"><time datetime="{{ $row['start']->toDateString() }}">{{ $row['start']->format('d/m/Y') }}</time></td>
                    <td class="px-3 py-3 font-mono"><time datetime="{{ $row['end']->toDateString() }}">{{ $row['end']->format('d/m/Y') }}</time></td>
                    <td class="px-3 py-3 text-right font-mono">{{ $row['is_milestone'] ? '0' : $row['start']->diffInDays($row['end']) + 1 }}</td>
                    <td class="px-3 py-3">{{ $scopeLabels[$row['scope_item_id'] ?? ''] ?? 'Sin alcance' }}</td>
                    <td class="px-3 py-3">
                        @php($preds = collect($row['predecessor_ids'])->map(fn ($id) => $names[$id] ?? null)->filter()->all())
                        {{ $preds === [] ? 'Ninguna' : implode(', ', $preds) }}
                    </td>
                    @if($editable)
                        <td class="px-3 py-3">
                            <div class="flex flex-wrap justify-end gap-1">
                                <a href="{{ route('schedule.index', [$project, 'vista' => 'tabla', 'actividad' => $row['id']]) }}" class="{{ $action }}">
                                    Editar o eliminar<span class="sr-only"> {{ $row['name'] }}</span>
                                </a>
                            </div>
                        </td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
