@props(['widget', 'portfolio', 'phases', 'healthOptions'])

<x-cmi.widget-card :widget="$widget" subtitle="Acceso directo al cuadro de mando de cada proyecto">
    <search aria-label="Filtrar tabla de proyectos del CMI">
        <form method="GET" action="{{ route('scorecards.portfolio') }}" class="mb-4 flex flex-wrap items-end gap-3 rounded-xl border border-borde bg-fondo p-3.5">
            @foreach (['gerente', 'corte', 'orden'] as $preservedParam)
                @if (request()->filled($preservedParam))
                    <input type="hidden" name="{{ $preservedParam }}" value="{{ request($preservedParam) }}">
                @endif
            @endforeach
            <div class="min-w-44 flex-1">
                <label for="filtro-salud" class="block text-xs font-semibold text-texto">Semáforo de salud</label>
                <select id="filtro-salud"
                        name="salud"
                        @error('salud') aria-invalid="true" aria-describedby="filtro-salud-error" @enderror
                        class="mt-1 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm text-texto">
                    <option value="">Todos los estados de salud</option>
                    @foreach ($healthOptions as $option)
                        <option value="{{ $option->value }}" @selected(($portfolio->filters['salud'] ?? '') === $option->value)>
                            {{ $option->label() }}
                        </option>
                    @endforeach
                </select>
                @error('salud')
                    <p id="filtro-salud-error" role="alert" class="mt-1 text-xs font-medium text-salud-rojo">{{ $message }}</p>
                @enderror
            </div>

            <div class="min-w-44 flex-1">
                <label for="filtro-fase" class="block text-xs font-semibold text-texto">Fase</label>
                <select id="filtro-fase"
                        name="fase"
                        @error('fase') aria-invalid="true" aria-describedby="filtro-fase-error" @enderror
                        class="mt-1 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm text-texto">
                    <option value="">Todas las fases</option>
                    @foreach ($phases as $phase)
                        <option value="{{ $phase->value }}" @selected(($portfolio->filters['fase'] ?? '') === $phase->value)>
                            {{ $phase->label() }}
                        </option>
                    @endforeach
                </select>
                @error('fase')
                    <p id="filtro-fase-error" role="alert" class="mt-1 text-xs font-medium text-salud-rojo">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-wrap gap-2">
                <button type="submit"
                        class="inline-flex min-h-11 items-center justify-center rounded-full bg-primario px-5 text-sm font-semibold text-white transition hover:bg-primario-hover">
                    Filtrar
                </button>
                @if ($portfolio->filters !== [])
                    <a href="{{ route('scorecards.portfolio') }}"
                       class="inline-flex min-h-11 items-center justify-center rounded-full border border-texto-secundario bg-superficie px-4 text-sm font-medium text-texto no-underline transition hover:bg-fondo">
                        Quitar filtros
                    </a>
                @endif
            </div>
        </form>
    </search>

    @if ($portfolio->totalProjects === 0)
        <div class="rounded-xl bg-fondo p-8 text-center">
            <p class="text-base font-semibold text-texto">No hay proyectos registrados todavía.</p>
            <p class="mt-1 text-sm text-texto-secundario">Crea un proyecto desde el portafolio para comenzar a medir el desempeño.</p>
            <a href="{{ route('projects.index') }}"
               class="mt-4 inline-flex min-h-11 items-center justify-center rounded-full bg-primario px-5 text-sm font-semibold text-white no-underline hover:bg-primario-hover">
                Ir al portafolio
            </a>
        </div>
    @elseif ($portfolio->projects === [])
        <div class="rounded-xl bg-fondo p-8 text-center">
            <p class="text-base font-semibold text-texto">Ningún proyecto coincide con los filtros aplicados.</p>
            <a href="{{ route('scorecards.portfolio') }}"
               class="mt-3 inline-flex min-h-11 items-center justify-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto no-underline hover:bg-fondo">
                Quitar filtros
            </a>
        </div>
    @else
        <div role="region" tabindex="0" aria-label="Listado gerencial de proyectos y salud" class="table-region">
            <table class="w-full border-collapse text-left text-sm">
                <caption class="sr-only">Listado gerencial de proyectos con fase actual, días en fase, entregables obligatorios y semáforo de salud</caption>
                <thead class="border-b border-borde bg-fondo text-xs text-texto-secundario">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-semibold">Proyecto</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Gerente</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Fase actual</th>
                        <th scope="col" class="px-4 py-3 text-right font-semibold">Días en fase</th>
                        <th scope="col" class="px-4 py-3 text-right font-semibold">Obligatorios</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Salud</th>
                        <th scope="col" class="px-4 py-3 text-right font-semibold">Acción</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-borde">
                    @foreach ($portfolio->projects as $item)
                        <tr class="hover:bg-fondo/60">
                            <th scope="row" class="px-4 py-3 font-semibold text-texto">
                                {{ $item->project->name }}
                                <span class="mt-0.5 block text-xs font-normal text-texto-secundario">
                                    {{ $item->statusSetting->label }}
                                </span>
                            </th>
                            <td class="px-4 py-3 text-xs text-texto">
                                {{ $item->manager?->name ?? 'Sin gerente' }}
                                @if ($item->manager && ! $item->manager->isActive())
                                    <span class="block font-semibold text-salud-rojo">(desactivado)</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $item->currentPhase->surfaceClasses() }}">
                                    {{ $item->currentPhase->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs font-semibold text-texto">
                                {{ $item->daysInCurrentPhase }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs font-semibold text-texto">
                                {{ $item->mandatoryCompleted }}/{{ $item->mandatoryTotal }}
                            </td>
                            <td class="px-4 py-3">
                                <x-cmi.health-badge :health="$item->health" />
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('projects.scorecard', $item->project) }}"
                                   class="inline-flex min-h-11 items-center gap-1 rounded-full border border-primario bg-primario-suave px-3.5 text-xs font-semibold text-primario no-underline transition hover:bg-primario hover:text-white">
                                    <span>Abrir CMI<span class="sr-only"> de {{ $item->project->name }}</span></span>
                                    <x-icon name="chevron-right" size="size-3.5" />
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-cmi.widget-card>
