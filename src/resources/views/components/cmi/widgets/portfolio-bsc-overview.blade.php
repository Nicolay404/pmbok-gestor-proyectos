@props(['widget', 'portfolioBsc'])

@php
    $overview = $portfolioBsc->perspectiveOverview;
@endphp

<section aria-labelledby="widget-{{ $widget->id }}"
         class="{{ $widget->gridSpanClasses() }} rounded-tarjeta border border-borde bg-superficie p-5">
    <div class="border-b border-borde/80 pb-3">
        <h2 id="widget-{{ $widget->id }}" class="text-base font-bold text-texto">
            {{ $widget->title }}
        </h2>
        <p class="mt-0.5 text-xs text-texto-secundario">
            Consolidado de las cuatro perspectivas del Balanced Scorecard a fecha de corte {{ $portfolioBsc->cutOffDate }}.
        </p>
    </div>

    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <article class="rounded-xl border border-borde/80 bg-fondo/50 p-4">
            <h3 class="text-xs font-bold uppercase tracking-wide text-primario">Financiera</h3>
            <dl class="mt-3 space-y-2 text-xs">
                <div class="flex justify-between gap-2">
                    <dt class="text-texto-secundario">CPI ponderado</dt>
                    <dd class="font-mono font-bold text-texto">{{ $overview['financial']['weighted_cpi'] !== null ? number_format($overview['financial']['weighted_cpi'], 2, '.', '') : 'Sin datos' }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-texto-secundario">Desviación CV% prom.</dt>
                    <dd class="font-mono font-bold text-texto">{{ $overview['financial']['avg_budget_deviation'] !== null ? number_format($overview['financial']['avg_budget_deviation'], 1, '.', '').' %' : 'Sin datos' }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-texto-secundario">EAC / BAC prom.</dt>
                    <dd class="font-mono font-bold text-texto">{{ $overview['financial']['eac_vs_bac'] !== null ? number_format($overview['financial']['eac_vs_bac'], 1, '.', '').' %' : 'Sin datos' }}</dd>
                </div>
            </dl>
        </article>

        <article class="rounded-xl border border-borde/80 bg-fondo/50 p-4">
            <h3 class="text-xs font-bold uppercase tracking-wide text-primario">Cliente e interesados</h3>
            <dl class="mt-3 space-y-2 text-xs">
                <div class="flex justify-between gap-2">
                    <dt class="text-texto-secundario">Entregables aceptados</dt>
                    <dd class="font-mono font-bold text-texto">{{ $overview['client_stakeholders']['accepted_deliverables_percent'] !== null ? number_format($overview['client_stakeholders']['accepted_deliverables_percent'], 1, '.', '').' %' : 'Sin datos' }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-texto-secundario">Satisfacción sponsor</dt>
                    <dd class="font-mono font-bold text-texto">{{ $overview['client_stakeholders']['avg_sponsor_satisfaction'] !== null ? number_format($overview['client_stakeholders']['avg_sponsor_satisfaction'], 2, '.', '').' / 5' : 'Sin datos' }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-texto-secundario">Incidentes abiertos</dt>
                    <dd class="font-mono font-bold text-texto">{{ $overview['client_stakeholders']['open_incidents_total'] }}</dd>
                </div>
            </dl>
        </article>

        <article class="rounded-xl border border-borde/80 bg-fondo/50 p-4">
            <h3 class="text-xs font-bold uppercase tracking-wide text-primario">Procesos internos</h3>
            <dl class="mt-3 space-y-2 text-xs">
                <div class="flex justify-between gap-2">
                    <dt class="text-texto-secundario">SPI ponderado</dt>
                    <dd class="font-mono font-bold text-texto">{{ $overview['internal_processes']['weighted_spi'] !== null ? number_format($overview['internal_processes']['weighted_spi'], 2, '.', '') : 'Sin datos' }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-texto-secundario">Hitos cumplidos</dt>
                    <dd class="font-mono font-bold text-texto">{{ $overview['internal_processes']['milestones_percent'] !== null ? number_format($overview['internal_processes']['milestones_percent'], 1, '.', '').' %' : 'Sin datos' }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-texto-secundario">Cambios (aprob. / rech.)</dt>
                    <dd class="font-mono font-bold text-texto">{{ $overview['internal_processes']['approved_changes_total'] }} / {{ $overview['internal_processes']['rejected_changes_total'] }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-texto-secundario">Riesgos altos abiertos</dt>
                    <dd class="font-mono font-bold text-texto">{{ $overview['internal_processes']['high_open_risks_total'] }}</dd>
                </div>
            </dl>
        </article>

        <article class="rounded-xl border border-borde/80 bg-fondo/50 p-4">
            <h3 class="text-xs font-bold uppercase tracking-wide text-primario">Aprendizaje y crecimiento</h3>
            <dl class="mt-3 space-y-2 text-xs">
                <div class="flex justify-between gap-2">
                    <dt class="text-texto-secundario">Lecciones aprendidas</dt>
                    <dd class="font-mono font-bold text-texto">{{ $overview['learning_growth']['lessons_total'] }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-texto-secundario">Capacitación prom.</dt>
                    <dd class="font-mono font-bold text-texto">{{ $overview['learning_growth']['avg_training_hours'] !== null ? number_format($overview['learning_growth']['avg_training_hours'], 1, '.', '').' h' : 'Sin datos' }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-texto-secundario">Rotación promedio</dt>
                    <dd class="font-mono font-bold text-texto">{{ $overview['learning_growth']['global_rotation_percent'] !== null ? number_format($overview['learning_growth']['global_rotation_percent'], 1, '.', '').' %' : 'Sin datos' }}</dd>
                </div>
            </dl>
        </article>
    </div>
</section>
