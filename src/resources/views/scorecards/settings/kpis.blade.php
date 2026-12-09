@extends('layouts.app')

@section('titulo', 'Metas y umbrales del CMI')
@section('migas', 'Configuración / Metas y umbrales del CMI')
@section('encabezado', 'Metas y umbrales del CMI')

@section('acciones')
    <a href="{{ route('scorecards.portfolio') }}"
       class="inline-flex min-h-11 items-center gap-2 rounded-full border border-texto-secundario bg-superficie px-4 py-2 text-sm font-semibold text-texto no-underline transition hover:bg-fondo">
        <x-icon name="bar-chart" size="size-4" />
        <span>Ver CMI del portafolio</span>
    </a>
    <form method="POST"
          action="{{ route('cmi-settings.reset') }}"
          data-cmi-confirm="¿Restablecer todas las metas y umbrales del CMI a los valores predeterminados del sistema?">
        @csrf
        <button type="submit"
                class="inline-flex min-h-11 items-center gap-2 rounded-full border border-texto-secundario bg-superficie px-4 py-2 text-sm font-semibold text-texto transition hover:bg-fondo">
            <span>Restablecer todo</span>
        </button>
    </form>
@endsection

@section('contenido')
    @php
        $inputClass = 'min-h-11 w-full rounded-xl border border-texto-secundario/65 bg-superficie px-3 py-2 text-right font-mono text-sm text-texto focus:border-primario focus:outline-none';
        $totalKpis = collect($definitions)->count();
    @endphp

    @if (session('status'))
        <output class="mb-6 block rounded-tarjeta border border-salud-verde/30 bg-salud-verde-fondo px-5 py-3 text-sm font-medium text-salud-verde">
            {{ session('status') }}
        </output>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-6 rounded-tarjeta border border-salud-rojo/30 bg-salud-rojo-fondo px-5 py-4 text-sm text-salud-rojo">
            <p class="font-semibold">Revisa los valores de metas y umbrales antes de guardar:</p>
            <ul class="mt-2 list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-6 flex flex-wrap items-center gap-x-6 gap-y-2 rounded-tarjeta border border-borde bg-superficie px-5 py-4 text-sm text-texto-secundario">
        <p><span class="text-lg font-bold text-texto">{{ $totalKpis }}</span> indicadores</p>
        <p><span class="text-lg font-bold text-texto">{{ count($perspectives) }}</span> perspectivas</p>
        <p class="basis-full text-texto-secundario sm:ml-auto sm:basis-auto">
            El semáforo se calcula con la meta y los umbrales de cada indicador, según su criterio.
        </p>
    </div>

    <form method="POST" action="{{ route('cmi-settings.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        @foreach ($perspectives as $perspective)
            @php
                $items = collect($definitions)->filter(fn ($d) => $d['perspective'] === $perspective->value);
            @endphp
            <section aria-labelledby="perspectiva-{{ $perspective->value }}"
                     class="overflow-hidden rounded-tarjeta border border-borde bg-superficie">
                <header class="flex flex-wrap items-start justify-between gap-3 border-b border-borde bg-fondo/60 px-6 py-4">
                    <div class="min-w-0">
                        <h2 id="perspectiva-{{ $perspective->value }}" class="text-lg font-bold text-texto">
                            Perspectiva: {{ $perspective->label() }}
                        </h2>
                        <p class="mt-1 text-sm text-texto-secundario">
                            {{ $perspective->description() }} (PMBOK 7: {{ $perspective->pmbokDomains() }})
                        </p>
                    </div>
                    <span class="inline-flex shrink-0 items-center rounded-full bg-primario/10 px-3 py-1 text-sm font-semibold text-primario">
                        {{ $items->count() }} {{ $items->count() === 1 ? 'indicador' : 'indicadores' }}
                    </span>
                </header>

                <div role="region"
                     tabindex="0"
                     aria-label="Tabla de metas y umbrales de la perspectiva {{ $perspective->label() }}"
                     class="overflow-x-auto">
                    <table class="w-full min-w-[820px] table-fixed text-left text-sm">
                        <caption class="sr-only">Metas y umbrales configurables de la perspectiva {{ $perspective->label() }}</caption>
                        <colgroup>
                            <col class="w-[34%]">
                            <col class="w-[20%]">
                            <col class="w-[15%]">
                            <col class="w-[15%]">
                            <col class="w-[16%]">
                        </colgroup>
                        <thead class="border-b border-borde text-sm text-texto-secundario">
                            <tr>
                                <th scope="col" class="px-6 py-3 font-semibold">Indicador y fórmula</th>
                                <th scope="col" class="px-3 py-3 font-semibold">Criterio</th>
                                <th scope="col" class="px-3 py-3 text-right font-semibold">Meta</th>
                                <th scope="col" class="px-3 py-3 text-right font-semibold">
                                    <span class="inline-flex items-center gap-1.5"><span aria-hidden="true" class="size-2.5 rounded-full bg-salud-verde"></span>Umbral Verde</span>
                                </th>
                                <th scope="col" class="px-6 py-3 text-right font-semibold">
                                    <span class="inline-flex items-center gap-1.5"><span aria-hidden="true" class="size-2.5 rounded-full bg-salud-ambar"></span>Umbral Ámbar</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-borde/70">
                            @foreach ($definitions as $code => $definition)
                                @if ($definition['perspective'] === $perspective->value)
                                    @php
                                        $current = $settings[$code];
                                        $direction = \App\Enums\KpiDirection::from($definition['direction']);
                                    @endphp
                                    <tr class="transition hover:bg-fondo/50">
                                        <th scope="row" class="px-6 py-4 align-top font-normal">
                                            <p class="font-semibold text-texto">{{ $definition['name'] }}</p>
                                            <p class="mt-1 break-words font-mono text-sm text-primario">{{ $definition['formula'] }}</p>
                                            <p class="mt-1 text-sm text-texto-secundario">{{ $definition['source'] }}</p>
                                        </th>
                                        <td class="px-3 py-4 align-top">
                                            <span class="inline-flex rounded-md bg-primario/10 px-2 py-1 text-sm font-semibold text-primario">
                                                {{ $direction->label() }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-4 align-top">
                                            <label for="kpi-{{ $code }}-target" class="sr-only">Meta de {{ $definition['name'] }}</label>
                                            <input id="kpi-{{ $code }}-target"
                                                   name="kpis[{{ $code }}][target]"
                                                   type="number"
                                                   step="0.01"
                                                   @error("kpis.{$code}.target") aria-invalid="true" aria-describedby="kpi-{{ $code }}-target-error" @enderror
                                                   value="{{ old("kpis.{$code}.target", $current->target) }}"
                                                   class="{{ $inputClass }}">
                                            @error("kpis.{$code}.target")
                                                <p id="kpi-{{ $code }}-target-error" role="alert" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p>
                                            @enderror
                                        </td>
                                        <td class="px-3 py-4 align-top">
                                            <label for="kpi-{{ $code }}-green" class="sr-only">Umbral verde de {{ $definition['name'] }}</label>
                                            <input id="kpi-{{ $code }}-green"
                                                   name="kpis[{{ $code }}][green_threshold]"
                                                   type="number"
                                                   step="0.01"
                                                   @error("kpis.{$code}.green_threshold") aria-invalid="true" aria-describedby="kpi-{{ $code }}-green-error" @enderror
                                                   value="{{ old("kpis.{$code}.green_threshold", $current->green_threshold) }}"
                                                   class="{{ $inputClass }}">
                                            @error("kpis.{$code}.green_threshold")
                                                <p id="kpi-{{ $code }}-green-error" role="alert" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p>
                                            @enderror
                                        </td>
                                        <td class="px-6 py-4 align-top">
                                            <label for="kpi-{{ $code }}-amber" class="sr-only">Umbral ámbar de {{ $definition['name'] }}</label>
                                            <input id="kpi-{{ $code }}-amber"
                                                   name="kpis[{{ $code }}][amber_threshold]"
                                                   type="number"
                                                   step="0.01"
                                                   @error("kpis.{$code}.amber_threshold") aria-invalid="true" aria-describedby="kpi-{{ $code }}-amber-error" @enderror
                                                   value="{{ old("kpis.{$code}.amber_threshold", $current->amber_threshold) }}"
                                                   class="{{ $inputClass }}">
                                            @error("kpis.{$code}.amber_threshold")
                                                <p id="kpi-{{ $code }}-amber-error" role="alert" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p>
                                            @enderror
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach

        <section aria-labelledby="umbrales-operativos" class="overflow-hidden rounded-tarjeta border border-borde bg-superficie">
            <header class="border-b border-borde bg-fondo/60 px-6 py-4">
                <h2 id="umbrales-operativos" class="text-lg font-bold text-texto">Umbrales operativos base (Spec 005)</h2>
                <p class="mt-1 text-sm text-texto-secundario">
                    Controlan las alertas de permanencia en fase y cercanía de la fecha fin planificada en el semáforo operativo general.
                </p>
            </header>

            <div class="grid gap-5 px-6 py-5 sm:grid-cols-3">
                <div>
                    <label for="phase_days_warning" class="flex items-center gap-2 text-sm font-semibold text-texto">
                        <span aria-hidden="true" class="size-2.5 rounded-full bg-salud-ambar"></span>
                        Días en fase para alerta (Ámbar)
                    </label>
                    <input id="phase_days_warning"
                           name="operational[phase_days_warning]"
                           type="number"
                           min="1"
                           max="365"
                           value="{{ old('operational.phase_days_warning', $operational['phase_days_warning']) }}"
                           @error('operational.phase_days_warning') aria-invalid="true" aria-describedby="phase_days_warning_error" @enderror
                           class="mt-2 {{ $inputClass }}">
                    @error('operational.phase_days_warning')
                        <p id="phase_days_warning_error" role="alert" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="phase_days_critical" class="flex items-center gap-2 text-sm font-semibold text-texto">
                        <span aria-hidden="true" class="size-2.5 rounded-full bg-salud-rojo"></span>
                        Días en fase para crítico (Rojo)
                    </label>
                    <input id="phase_days_critical"
                           name="operational[phase_days_critical]"
                           type="number"
                           min="2"
                           max="730"
                           value="{{ old('operational.phase_days_critical', $operational['phase_days_critical']) }}"
                           @error('operational.phase_days_critical') aria-invalid="true" aria-describedby="phase_days_critical_error" @enderror
                           class="mt-2 {{ $inputClass }}">
                    @error('operational.phase_days_critical')
                        <p id="phase_days_critical_error" role="alert" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="schedule_warning_days" class="block text-sm font-semibold text-texto">Días previos al vencimiento del plazo</label>
                    <input id="schedule_warning_days"
                           name="operational[schedule_warning_days]"
                           type="number"
                           min="0"
                           max="180"
                           value="{{ old('operational.schedule_warning_days', $operational['schedule_warning_days']) }}"
                           @error('operational.schedule_warning_days') aria-invalid="true" aria-describedby="schedule_warning_days_error" @enderror
                           class="mt-2 {{ $inputClass }}">
                    @error('operational.schedule_warning_days')
                        <p id="schedule_warning_days_error" role="alert" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </section>

        <div class="sticky bottom-0 z-10 -mx-1 flex justify-end rounded-tarjeta border border-borde bg-superficie/95 px-5 py-3 backdrop-blur">
            <button type="submit"
                    class="inline-flex min-h-11 items-center gap-2 rounded-full bg-primario px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-primario-hover">
                <span>Guardar metas y umbrales</span>
            </button>
        </div>
    </form>
@endsection
