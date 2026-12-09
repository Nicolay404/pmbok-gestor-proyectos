{{-- Comparación planificado frente a real del informe final (spec 009, research R4). Recibe $figures. --}}
@php
    use App\Data\CharterData;
    use App\Enums\HealthStatus;

    $money = static function (?int $cents): string {
        if ($cents === null) {
            return 'Sin datos';
        }

        return ($cents < 0 ? '-' : '').CharterData::formatBudget(abs($cents));
    };
    $number = static fn (int|float|null $value, int $decimals = 2): string => $value === null ? 'Sin datos' : number_format($value, $decimals);
    $days = static fn (?int $value): string => $value === null ? 'Sin datos' : $value.' días';
    $date = static fn (?string $value): string => $value ?? 'Sin datos';
    $health = static fn (?string $value): ?HealthStatus => $value === null ? null : HealthStatus::tryFrom($value);

    $scope = $figures['scope'];
    $schedule = $figures['schedule'];
    $cost = $figures['cost'];
    $quality = $figures['quality'];
    $evm = $figures['evm'];
    $versions = $figures['baseline_versions'];
@endphp

<div class="overflow-x-auto">
    <table class="w-full min-w-[40rem] text-left text-sm">
        <caption class="sr-only">Comparación del resultado real con las líneas base de alcance, cronograma, costo y calidad</caption>
        <thead>
            <tr class="border-b border-borde text-xs text-texto-secundario">
                <th scope="col" class="py-2 pr-3 font-semibold">Dimensión</th>
                <th scope="col" class="py-2 pr-3 font-semibold">Planificado</th>
                <th scope="col" class="py-2 pr-3 font-semibold">Real</th>
                <th scope="col" class="py-2 pr-3 font-semibold">Desviación</th>
                <th scope="col" class="py-2 font-semibold">Estado</th>
            </tr>
        </thead>
        <tbody>
            <tr class="border-b border-borde/60 align-top">
                <th scope="row" class="py-2.5 pr-3 font-semibold text-texto">Alcance</th>
                <td class="py-2.5 pr-3 text-texto">{{ $scope['planned'] }} entregables</td>
                <td class="py-2.5 pr-3 text-texto">{{ $scope['accepted'] }} aceptados</td>
                <td class="py-2.5 pr-3 text-texto">{{ $scope['planned'] - $scope['accepted'] }} sin aceptar; {{ $scope['rejected_events'] }} rechazo(s) en el historial</td>
                <td class="py-2.5"><x-monitoring.index-badge :status="$health($scope['status'])" /></td>
            </tr>
            <tr class="border-b border-borde/60 align-top">
                <th scope="row" class="py-2.5 pr-3 font-semibold text-texto">Cronograma</th>
                <td class="py-2.5 pr-3 text-texto">Fin {{ $date($schedule['planned_end']) }} ({{ $days($schedule['planned_days']) }})</td>
                <td class="py-2.5 pr-3 text-texto">Fin {{ $date($schedule['actual_end']) }} ({{ $days($schedule['actual_days']) }})</td>
                <td class="py-2.5 pr-3 text-texto">{{ $schedule['variance_days'] === null ? 'Sin datos' : ($schedule['variance_days'] > 0 ? $schedule['variance_days'].' días de atraso' : (-$schedule['variance_days']).' días de adelanto o a tiempo') }}</td>
                <td class="py-2.5"><x-monitoring.index-badge :status="$health($schedule['status'])" /></td>
            </tr>
            <tr class="border-b border-borde/60 align-top">
                <th scope="row" class="py-2.5 pr-3 font-semibold text-texto">Costo</th>
                <td class="py-2.5 pr-3 font-mono text-texto">{{ $money($cost['bac_cents']) }}</td>
                <td class="py-2.5 pr-3 font-mono text-texto">{{ $money($cost['ac_cents']) }}</td>
                <td class="py-2.5 pr-3 font-mono text-texto">{{ $money($evm['vac_cents']) }} (CPI {{ $number($cost['cpi']) }})</td>
                <td class="py-2.5"><x-monitoring.index-badge :status="$health($cost['status'])" /></td>
            </tr>
            <tr class="align-top">
                <th scope="row" class="py-2.5 pr-3 font-semibold text-texto">Calidad</th>
                <td class="py-2.5 pr-3 text-texto">{{ $quality['criteria'] }} criterios definidos</td>
                <td class="py-2.5 pr-3 text-texto">{{ $quality['incidents_resolved'] }} incidentes resueltos</td>
                <td class="py-2.5 pr-3 text-texto">{{ $quality['incidents_open'] }} incidente(s) abierto(s)</td>
                <td class="py-2.5"><x-monitoring.index-badge :status="$health($quality['status'])" /></td>
            </tr>
        </tbody>
    </table>
</div>

<dl class="mt-5 grid gap-3 sm:grid-cols-3 lg:grid-cols-6">
    @foreach ([
        'Valor planificado (PV)' => $money($evm['pv_cents']),
        'Valor ganado (EV)' => $money($evm['ev_cents']),
        'Variación de costo (CV)' => $money($evm['cv_cents']),
        'Variación de cronograma (SV)' => $money($evm['sv_cents']),
        'Costo por completar (ETC)' => $money($evm['etc_cents']),
        'Estimación a la conclusión (EAC)' => $money($cost['eac_cents']),
    ] as $label => $value)
        <div class="rounded-xl border border-borde bg-fondo/50 p-3">
            <dt class="text-xs text-texto-secundario">{{ $label }}</dt>
            <dd class="mt-1 font-mono text-sm font-bold text-texto">{{ $value }}</dd>
        </div>
    @endforeach
</dl>

<p class="mt-3 text-xs text-texto-secundario">
    Líneas base vigentes: alcance v{{ $versions['scope'] ?? '-' }}, cronograma v{{ $versions['schedule'] ?? '-' }}, costo v{{ $versions['cost'] ?? '-' }}.
</p>
