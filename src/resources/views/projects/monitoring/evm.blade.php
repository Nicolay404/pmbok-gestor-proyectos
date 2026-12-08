@extends('layouts.app')

@php
    use App\Data\CharterData;

    $statusSetting = $statuses[$project->status->value];
    $formatMoney = static function (?int $cents): string {
        if ($cents === null) {
            return 'Sin datos';
        }
        $prefix = $cents < 0 ? '-' : '';

        return $prefix.CharterData::formatBudget(abs($cents));
    };
    $formatIndex = static fn (?float $value): string => $value === null ? 'Sin datos' : number_format($value, 2);
@endphp

@section('titulo', $project->name.' | Valor ganado (EVM)')
@section('migas', 'Portafolio / '.$project->name.' / Seguimiento / Valor ganado')
@section('encabezado', $project->name)

@section('acciones')
    <div class="flex flex-wrap items-center gap-2.5">
        <x-status-badge :setting="$statusSetting" />
    </div>
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="monitoring" />
        <x-monitoring-nav :project="$project" active="evm" />

        <section aria-labelledby="evm-filtro-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 id="evm-filtro-titulo" class="text-xl font-bold text-texto">Valor ganado (EVM) a fecha de corte</h2>
                    <p class="mt-1 text-sm text-texto-secundario">
                        Umbrales de desempeño: Verde (En curso) &ge; <span class="font-mono">{{ number_format((float) $thresholds['green_min'], 2) }}</span>,
                        Ámbar (En riesgo) entre <span class="font-mono">{{ number_format((float) $thresholds['amber_min'], 2) }}</span> y <span class="font-mono">{{ number_format((float) $thresholds['green_min'] - 0.01, 2) }}</span>,
                        Rojo (Crítico) &lt; <span class="font-mono">{{ number_format((float) $thresholds['amber_min'], 2) }}</span>.
                    </p>
                </div>

                <search aria-label="Seleccionar fecha de corte EVM">
                    <form method="GET" action="{{ route('evm.index', $project) }}" class="flex flex-wrap items-end gap-2.5">
                        <div>
                            <label for="fecha-corte" class="block text-xs font-semibold text-texto">Fecha de corte</label>
                            <input id="fecha-corte" type="date" name="fecha_corte" value="{{ $cutOff }}"
                                   class="mt-1 block min-h-11 rounded-xl border border-texto-secundario bg-superficie px-3 py-2 font-mono text-sm text-texto" />
                        </div>
                        <button type="submit"
                                class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white transition hover:bg-primario-hover">
                            Calcular
                        </button>
                    </form>
                </search>
            </div>

            @if($report === null)
                <div class="mt-6 rounded-tarjeta border border-dashed border-borde bg-fondo/50 p-8 text-center">
                    <x-icon name="lock" size="size-8" class="mx-auto text-texto-secundario" />
                    <h3 class="mt-3 text-base font-semibold text-texto">Sin líneas base congeladas</h3>
                    <p class="mt-1 text-sm text-texto-secundario">
                        Para calcular el valor ganado se requieren las líneas base congeladas de cronograma y costo aprobadas en Planificación.
                    </p>
                </div>
            @else
                <div class="mt-5 flex flex-wrap items-center gap-3 rounded-xl border border-borde bg-fondo/50 px-4 py-3 text-xs text-texto-secundario">
                    <span>Fecha de corte: <strong class="font-mono text-texto">{{ $report->cutOffDate }}</strong></span>
                    <span>Línea base cronograma: <strong class="font-mono text-texto">v{{ $report->baselineVersions['schedule'] }}</strong></span>
                    <span>Línea base costo: <strong class="font-mono text-texto">v{{ $report->baselineVersions['cost'] }}</strong></span>
                    <span class="ml-auto inline-flex items-center gap-2">
                        <span>Desempeño general:</span>
                        <x-monitoring.index-badge :status="$report->overallStatus" />
                    </span>
                </div>

                <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <article class="rounded-tarjeta border border-borde bg-fondo/40 p-4">
                        <h3 class="text-xs font-semibold text-texto-secundario">BAC (Presupuesto total)</h3>
                        <p class="mt-1 font-mono text-xl font-bold text-texto">{{ $formatMoney($report->bacCents) }}</p>
                    </article>
                    <article class="rounded-tarjeta border border-borde bg-fondo/40 p-4">
                        <h3 class="text-xs font-semibold text-texto-secundario">PV (Valor planificado)</h3>
                        <p class="mt-1 font-mono text-xl font-bold text-texto">{{ $formatMoney($report->pvCents) }}</p>
                    </article>
                    <article class="rounded-tarjeta border border-borde bg-fondo/40 p-4">
                        <h3 class="text-xs font-semibold text-texto-secundario">EV (Valor ganado)</h3>
                        <p class="mt-1 font-mono text-xl font-bold text-texto">{{ $formatMoney($report->evCents) }}</p>
                    </article>
                    <article class="rounded-tarjeta border border-borde bg-fondo/40 p-4">
                        <h3 class="text-xs font-semibold text-texto-secundario">AC (Costo real)</h3>
                        <p class="mt-1 font-mono text-xl font-bold text-texto">{{ $formatMoney($report->acCents) }}</p>
                        @if($report->unlinkedActualCostCents > 0)
                            <p class="mt-1 text-xs text-texto-secundario">Incluye <span class="font-mono">{{ $formatMoney($report->unlinkedActualCostCents) }}</span> sin actividad.</p>
                        @endif
                    </article>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <article class="rounded-tarjeta border border-borde bg-superficie p-4">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xs font-semibold text-texto-secundario">CPI (Desempeño de costo)</h3>
                            <x-monitoring.index-badge :status="$report->cpiStatus" />
                        </div>
                        <p class="mt-2 font-mono text-2xl font-bold text-texto">{{ $formatIndex($report->cpi) }}</p>
                        <p class="mt-1 text-xs text-texto-secundario">CV = <span class="font-mono font-semibold text-texto">{{ $formatMoney($report->cvCents) }}</span></p>
                    </article>

                    <article class="rounded-tarjeta border border-borde bg-superficie p-4">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xs font-semibold text-texto-secundario">SPI (Desempeño de cronograma)</h3>
                            <x-monitoring.index-badge :status="$report->spiStatus" />
                        </div>
                        <p class="mt-2 font-mono text-2xl font-bold text-texto">{{ $formatIndex($report->spi) }}</p>
                        <p class="mt-1 text-xs text-texto-secundario">SV = <span class="font-mono font-semibold text-texto">{{ $formatMoney($report->svCents) }}</span></p>
                    </article>

                    <article class="rounded-tarjeta border border-borde bg-superficie p-4">
                        <h3 class="text-xs font-semibold text-texto-secundario">EAC (Estimación a la conclusión)</h3>
                        <p class="mt-2 font-mono text-2xl font-bold text-texto">{{ $formatMoney($report->eacCents) }}</p>
                        <p class="mt-1 text-xs text-texto-secundario">ETC (para completar): <span class="font-mono font-semibold text-texto">{{ $formatMoney($report->etcCents) }}</span></p>
                    </article>

                    <article class="rounded-tarjeta border border-borde bg-superficie p-4">
                        <h3 class="text-xs font-semibold text-texto-secundario">VAC (Variación a la conclusión)</h3>
                        <p class="mt-2 font-mono text-2xl font-bold text-texto">{{ $formatMoney($report->vacCents) }}</p>
                        <p class="mt-1 text-xs text-texto-secundario">BAC menos EAC proyectado.</p>
                    </article>
                </div>

                @if($canManage)
                    <form method="POST" action="{{ route('evm.store', $project) }}" class="mt-6 rounded-xl border border-borde bg-fondo/50 p-4" aria-labelledby="guardar-corte-titulo">
                        @csrf
                        <h3 id="guardar-corte-titulo" class="text-sm font-bold text-texto">Guardar corte formal de valor ganado</h3>
                        <input type="hidden" name="cut_off_date" value="{{ $report->cutOffDate }}" />
                        <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-end">
                            <div class="flex-1">
                                <label for="evm-note" class="block text-xs font-semibold text-texto">Nota de análisis (opcional)</label>
                                <input id="evm-note" type="text" name="note" value="{{ old('note') }}" maxlength="1000"
                                       @error('note') aria-invalid="true" aria-describedby="evm-note-error" @enderror
                                       class="mt-1 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm text-texto"
                                       placeholder="Resumen de hallazgos o acciones correctivas para este corte." />
                                @error('note')
                                    <p id="evm-note-error" role="alert" class="mt-1 text-xs font-medium text-salud-rojo">{{ $message }}</p>
                                @enderror
                            </div>
                            <button type="submit"
                                    class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-5 text-sm font-semibold text-white transition hover:bg-primario-hover">
                                <x-icon name="check-circle" size="size-4" />
                                <span>Guardar corte</span>
                            </button>
                        </div>
                    </form>
                @endif

                <section aria-label="Desglose EVM por actividad" class="table-region mt-6 overflow-hidden rounded-tarjeta border border-borde">
                    <table class="w-full min-w-[700px] border-collapse text-left text-sm">
                        <caption class="sr-only">Desglose de valor ganado por actividad del cronograma</caption>
                        <thead class="border-b border-borde bg-fondo text-xs font-semibold text-texto-secundario">
                            <tr>
                                <th scope="col" class="px-4 py-3">Actividad</th>
                                <th scope="col" class="px-4 py-3">Fechas</th>
                                <th scope="col" class="px-4 py-3 text-right">BAC</th>
                                <th scope="col" class="px-4 py-3 text-right">PV</th>
                                <th scope="col" class="px-4 py-3 text-right">Avance</th>
                                <th scope="col" class="px-4 py-3 text-right">EV</th>
                                <th scope="col" class="px-4 py-3 text-right">AC</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-borde">
                            @foreach ($report->activities as $row)
                                <tr>
                                    <th scope="row" class="px-4 py-3 font-semibold text-texto">
                                        {{ $row['name'] }}
                                        @if($row['is_milestone'])
                                            <span class="ml-1 text-xs font-normal text-texto-secundario">(Hito)</span>
                                        @endif
                                    </th>
                                    <td class="px-4 py-3 font-mono text-xs text-texto-secundario">{{ $row['start'] }} / {{ $row['end'] }}</td>
                                    <td class="px-4 py-3 text-right font-mono text-xs">{{ $formatMoney($row['bac_cents']) }}</td>
                                    <td class="px-4 py-3 text-right font-mono text-xs">{{ $formatMoney($row['pv_cents']) }}</td>
                                    <td class="px-4 py-3 text-right font-mono text-xs">{{ number_format((float) $row['progress'], 1) }} %</td>
                                    <td class="px-4 py-3 text-right font-mono text-xs">{{ $formatMoney($row['ev_cents']) }}</td>
                                    <td class="px-4 py-3 text-right font-mono text-xs">{{ $formatMoney($row['ac_cents']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            @endif
        </section>

        <section aria-labelledby="cortes-historial-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <h2 id="cortes-historial-titulo" class="text-lg font-bold text-texto">Historial de cortes guardados</h2>
            @if($snapshots->isEmpty())
                <p class="mt-2 text-sm text-texto-secundario">Aún no se han guardado cortes formales de valor ganado.</p>
            @else
                <section aria-label="Tabla de cortes EVM guardados" class="table-region mt-4 overflow-hidden rounded-tarjeta border border-borde">
                    <table class="w-full min-w-[680px] border-collapse text-left text-sm">
                        <caption class="sr-only">Cortes históricos de valor ganado</caption>
                        <thead class="border-b border-borde bg-fondo text-xs font-semibold text-texto-secundario">
                            <tr>
                                <th scope="col" class="px-4 py-3">Fecha de corte</th>
                                <th scope="col" class="px-4 py-3 text-right">PV</th>
                                <th scope="col" class="px-4 py-3 text-right">EV</th>
                                <th scope="col" class="px-4 py-3 text-right">AC</th>
                                <th scope="col" class="px-4 py-3 text-right">CPI</th>
                                <th scope="col" class="px-4 py-3 text-right">SPI</th>
                                <th scope="col" class="px-4 py-3">Estado</th>
                                <th scope="col" class="px-4 py-3">Nota</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-borde">
                            @foreach ($snapshots as $snap)
                                <tr>
                                    <th scope="row" class="px-4 py-3 font-mono text-xs font-semibold text-texto">{{ $snap->cut_off_date->format('d/m/Y') }}</th>
                                    <td class="px-4 py-3 text-right font-mono text-xs">{{ $formatMoney($snap->pv_cents) }}</td>
                                    <td class="px-4 py-3 text-right font-mono text-xs">{{ $formatMoney($snap->ev_cents) }}</td>
                                    <td class="px-4 py-3 text-right font-mono text-xs">{{ $formatMoney($snap->ac_cents) }}</td>
                                    <td class="px-4 py-3 text-right font-mono text-xs">{{ $formatIndex($snap->cpi !== null ? (float) $snap->cpi : null) }}</td>
                                    <td class="px-4 py-3 text-right font-mono text-xs">{{ $formatIndex($snap->spi !== null ? (float) $snap->spi : null) }}</td>
                                    <td class="px-4 py-3">
                                        <x-monitoring.index-badge :status="\App\Enums\HealthStatus::tryFrom((string) ($snap->overall_status ?? ''))" />
                                    </td>
                                    <td class="px-4 py-3 text-xs text-texto-secundario">{{ $snap->note ?? 'Sin nota' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            @endif
        </section>
    </div>
@endsection
