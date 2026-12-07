@props(['widget', 'portfolio'])

<x-cmi.widget-card :widget="$widget">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-borde bg-fondo px-4 py-3.5">
            <p class="text-xs font-medium text-texto-secundario">Total de proyectos</p>
            <p class="mt-1.5 font-mono text-3xl font-bold text-texto">{{ $portfolio->totalProjects }}</p>
        </div>

        <div class="rounded-xl border border-salud-verde/30 bg-salud-verde-fondo px-4 py-3.5">
            <p class="flex items-center gap-1.5 text-xs font-semibold text-salud-verde">
                <x-icon name="check-circle" size="size-4" />
                <span>En curso</span>
            </p>
            <p class="mt-1.5 font-mono text-3xl font-bold text-salud-verde">{{ $portfolio->healthCounts['green'] }}</p>
        </div>

        <div class="rounded-xl border border-salud-ambar/30 bg-salud-ambar-fondo px-4 py-3.5">
            <p class="flex items-center gap-1.5 text-xs font-semibold text-salud-ambar">
                <x-icon name="alert-triangle" size="size-4" />
                <span>En riesgo</span>
            </p>
            <p class="mt-1.5 font-mono text-3xl font-bold text-salud-ambar">{{ $portfolio->healthCounts['amber'] }}</p>
        </div>

        <div class="rounded-xl border border-salud-rojo/30 bg-salud-rojo-fondo px-4 py-3.5">
            <p class="flex items-center gap-1.5 text-xs font-semibold text-salud-rojo">
                <x-icon name="x-circle" size="size-4" />
                <span>Crítico</span>
            </p>
            <p class="mt-1.5 font-mono text-3xl font-bold text-salud-rojo">{{ $portfolio->healthCounts['red'] }}</p>
        </div>
    </div>
</x-cmi.widget-card>
