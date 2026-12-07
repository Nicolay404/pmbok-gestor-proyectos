{{--
    Diagrama de Gantt de consulta (research R8). La columna izquierda es una lista con todo el texto (nombre, fechas,
    hito y dependencias); el dibujo de la derecha es decorativo (aria-hidden) y la tabla equivalente tiene los mismos datos.
    Variables de `GanttBuilder::build()`: $gantt. Si $editable, cada fila ofrece editar y eliminar.
--}}
@props(['gantt', 'project', 'editable' => false])

@php
    $rowRem = 5;
    $count = count($gantt['rows']);
    $action = 'inline-flex min-h-9 items-center gap-1 rounded-full border border-borde bg-superficie px-2.5 text-xs font-medium text-texto no-underline hover:bg-fondo';
@endphp

<div data-view="gantt" class="overflow-x-auto">
    <div class="min-w-[760px]">
        <div class="grid grid-cols-[minmax(15rem,22rem)_1fr] gap-x-4">
            <p class="py-2 text-xs font-semibold text-texto-secundario">Actividad</p>
            <div class="relative h-8 border-b border-borde" aria-hidden="true">
                @foreach ($gantt['ticks'] as $tick)
                    <span class="absolute top-1.5 whitespace-nowrap text-[11px] text-texto-secundario" style="left: {{ $tick['left'] }}%">{{ $tick['label'] }}</span>
                @endforeach
            </div>

            <ol>
                @foreach ($gantt['rows'] as $index => $row)
                    <li class="flex flex-col justify-center gap-0.5 overflow-hidden border-b border-borde/60 py-1" style="height: {{ $rowRem }}rem">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="min-w-0 truncate font-semibold text-texto">
                                {{ $row['name'] }}
                                @if($row['is_milestone'])
                                    <span class="ml-1 inline-flex items-center gap-1 rounded-full border border-borde bg-superficie px-2 py-0.5 text-[11px] font-semibold text-texto-secundario">
                                        <span aria-hidden="true">◆</span><span>Hito</span>
                                    </span>
                                @endif
                            </p>
                            @if($editable)
                                <a href="{{ route('schedule.index', [$project, 'actividad' => $row['id']]) }}" class="{{ $action }}">
                                    Editar o eliminar<span class="sr-only"> {{ $row['name'] }}</span>
                                </a>
                            @endif
                        </div>
                        <p class="font-mono text-xs text-texto-secundario">
                            <time datetime="{{ $row['start']->toDateString() }}">{{ $row['start']->format('d/m/Y') }}</time>
                            @unless($row['is_milestone'])
                                <span aria-hidden="true">al</span><span class="sr-only">hasta</span>
                                <time datetime="{{ $row['end']->toDateString() }}">{{ $row['end']->format('d/m/Y') }}</time>
                                <span>({{ $row['duration'] }} {{ $row['duration'] === 1 ? 'día' : 'días' }})</span>
                            @endunless
                        </p>
                        @if($row['predecessors'] !== [])
                            <p class="truncate text-xs text-texto-secundario">Depende de: {{ implode(', ', $row['predecessors']) }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>

            <div class="relative" style="height: {{ $count * $rowRem }}rem" aria-hidden="true">
                @foreach ($gantt['ticks'] as $tick)
                    <span class="absolute inset-y-0 border-l border-borde/60" style="left: {{ $tick['left'] }}%"></span>
                @endforeach

                @foreach ($gantt['rows'] as $index => $row)
                    @if($row['is_milestone'])
                        <span data-milestone class="absolute size-4 rotate-45 border-2 border-superficie bg-primario-hover"
                              style="top: calc({{ $index * $rowRem }}rem + {{ $rowRem / 2 }}rem - 0.5rem); left: calc({{ $row['left'] }}% - 0.5rem)"></span>
                    @else
                        <span class="absolute h-5 min-w-2 rounded-md bg-primario/85"
                              style="top: calc({{ $index * $rowRem }}rem + {{ $rowRem / 2 }}rem - 0.625rem); left: {{ $row['left'] }}%; width: {{ $row['width'] }}%"></span>
                    @endif
                @endforeach

                <svg class="pointer-events-none absolute inset-0 h-full w-full text-texto-secundario" viewBox="0 0 100 {{ $count * 10 }}" preserveAspectRatio="none" focusable="false">
                    @foreach ($gantt['links'] as $link)
                        @php
                            $from = $gantt['rows'][$link['from']];
                            $to = $gantt['rows'][$link['to']];
                            $x1 = $from['left'] + $from['width'];
                            $x2 = $to['left'];
                            $y1 = $link['from'] * 10 + 5;
                            $y2 = $link['to'] * 10 + 5;
                            $xm = min($x2, $x1 + 0.6);
                        @endphp
                        <path d="M{{ $x1 }} {{ $y1 }} H{{ $xm }} V{{ $y2 }} H{{ $x2 }}" fill="none" stroke="currentColor" stroke-width="1.2" vector-effect="non-scaling-stroke" />
                    @endforeach
                </svg>
            </div>
        </div>
    </div>
</div>
