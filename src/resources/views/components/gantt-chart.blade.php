{{--
    Diagrama de Gantt de consulta (research R8). La columna izquierda es una lista con todo el texto (nombre, fechas,
    hito y dependencias); el dibujo de la derecha es decorativo (aria-hidden) y la tabla equivalente tiene los mismos datos.
    Variables de `GanttBuilder::build()`: $gantt. Si $editable, cada fila ofrece editar y eliminar.
--}}
@props(['gantt', 'project', 'editable' => false])

@php
    $rowRem = 5.25;
    $count = count($gantt['rows']);
    $action = 'inline-flex min-h-8 items-center gap-1 rounded-full border border-borde bg-superficie px-2.5 text-xs font-medium text-texto no-underline transition hover:border-primario hover:bg-primario-suave/60';
@endphp

<div data-view="gantt" tabindex="0" role="region" aria-label="Diagrama de Gantt del cronograma" class="table-region rounded-tarjeta border border-borde bg-superficie">
    <div class="min-w-[820px] pr-6">
        <div class="grid grid-cols-[minmax(16rem,23rem)_1fr]">
            <p class="flex items-center border-b border-r border-borde bg-fondo/80 px-4 py-2.5 text-xs font-semibold text-texto-secundario">
                Actividad
            </p>
            <div class="relative h-10 border-b border-borde bg-fondo/80 pr-4" aria-hidden="true">
                @foreach ($gantt['ticks'] as $tick)
                    <span class="absolute top-3 -translate-x-1/2 whitespace-nowrap font-mono text-[11px] font-medium text-texto-secundario"
                          style="left: {{ min(max((float) $tick['left'], 3), 96) }}%">
                        {{ $tick['label'] }}
                    </span>
                @endforeach
            </div>

            <ol class="border-r border-borde">
                @foreach ($gantt['rows'] as $index => $row)
                    <li class="anim-stagger flex flex-col justify-center gap-0.5 overflow-hidden border-b border-borde/60 px-4 py-1.5 transition-colors hover:bg-primario-suave/25 last:border-b-0 {{ $index % 2 === 1 ? 'bg-fondo/35' : 'bg-superficie' }}"
                        style="height: {{ $rowRem }}rem; --stagger: {{ $index }};">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="min-w-0 truncate text-sm font-semibold text-texto">
                                {{ $row['name'] }}
                                @if($row['is_milestone'])
                                    <span class="ml-1.5 inline-flex items-center gap-1 rounded-full border border-primario/30 bg-primario-suave px-2 py-0.5 text-[11px] font-semibold text-primario">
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
                                <span class="font-semibold text-texto">({{ $row['duration'] }} {{ $row['duration'] === 1 ? 'día' : 'días' }})</span>
                            @endunless
                        </p>
                        @if($row['predecessors'] !== [])
                            <p class="truncate text-xs text-texto-secundario">Depende de: {{ implode(', ', $row['predecessors']) }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>

            <div class="relative overflow-hidden" style="height: {{ $count * $rowRem }}rem" aria-hidden="true">
                {{-- Bandas alternadas horizontales --}}
                @foreach ($gantt['rows'] as $index => $row)
                    <span class="absolute inset-x-0 border-b border-borde/60 last:border-b-0 {{ $index % 2 === 1 ? 'bg-fondo/35' : 'bg-superficie' }}"
                          style="top: {{ $index * $rowRem }}rem; height: {{ $rowRem }}rem"></span>
                @endforeach

                {{-- Líneas guía verticales --}}
                @foreach ($gantt['ticks'] as $tick)
                    <span class="absolute inset-y-0 border-l border-dashed border-borde/70" style="left: {{ $tick['left'] }}%"></span>
                @endforeach

                {{-- Líneas de dependencia entre actividades --}}
                <svg class="pointer-events-none absolute inset-0 h-full w-full text-primario/45" viewBox="0 0 100 {{ $count * 10 }}" preserveAspectRatio="none" focusable="false">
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
                        <path d="M{{ $x1 }} {{ $y1 }} H{{ $xm }} V{{ $y2 }} H{{ $x2 }}" fill="none" stroke="currentColor" stroke-width="1.5" vector-effect="non-scaling-stroke" />
                    @endforeach
                </svg>

                {{-- Barras e hitos animados --}}
                @foreach ($gantt['rows'] as $index => $row)
                    @if($row['is_milestone'])
                        <span data-milestone
                              class="gantt-milestone gantt-milestone-anim absolute z-10 size-4 rotate-45 rounded-[3px] border-2 border-superficie bg-primario-hover ring-4 ring-primario-suave"
                              style="--stagger: {{ $index }}; top: calc({{ $index * $rowRem }}rem + {{ $rowRem / 2 }}rem - 0.5rem); left: calc({{ $row['left'] }}% - 0.5rem)">
                            <span class="gantt-bar-tooltip absolute bottom-full left-1/2 z-20 mb-2 -rotate-45 whitespace-nowrap rounded-lg bg-estado-oscuro px-2.5 py-1 font-mono text-[11px] font-medium text-white shadow-md">
                                ◆ {{ $row['start']->format('d/m/Y') }}
                            </span>
                        </span>
                    @else
                        <span class="gantt-bar gantt-bar-anim absolute z-10 flex h-6 min-w-2 items-center justify-end rounded-full px-2"
                              style="--stagger: {{ $index }}; top: calc({{ $index * $rowRem }}rem + {{ $rowRem / 2 }}rem - 0.75rem); left: {{ $row['left'] }}%; width: {{ $row['width'] }}%">
                            @if((float) $row['width'] >= 10)
                                <span class="truncate font-mono text-[10px] font-bold text-white">{{ $row['duration'] }}d</span>
                            @endif
                            <span class="gantt-bar-tooltip absolute bottom-full left-1/2 z-20 mb-1.5 whitespace-nowrap rounded-lg bg-estado-oscuro px-2.5 py-1 font-mono text-[11px] font-medium text-white shadow-md">
                                {{ $row['start']->format('d/m') }} → {{ $row['end']->format('d/m') }} ({{ $row['duration'] }}d)
                            </span>
                        </span>
                    @endif
                @endforeach
            </div>
        </div>
    </div>
</div>
