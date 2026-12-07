{{-- Entregables de una fase (los "archivos" de la carpeta). Las acciones dependen de la Policy y de la fase. --}}
@props(['project', 'phase', 'deliverables', 'people', 'editable' => false])

<div class="overflow-x-auto">
    <table class="w-full min-w-[720px] border-collapse text-left text-sm">
        <caption class="sr-only">Entregables de la fase {{ $phase->label() }}</caption>
        <thead>
            <tr class="border-b border-borde text-xs uppercase tracking-wide text-texto-secundario">
                <th scope="col" class="px-4 py-3 font-semibold">Entregable</th>
                <th scope="col" class="px-4 py-3 font-semibold">Dominios PMBOK 7</th>
                <th scope="col" class="px-4 py-3 font-semibold">Estado</th>
                <th scope="col" class="px-4 py-3 font-semibold">Evidencia</th>
                <th scope="col" class="px-4 py-3 font-semibold">Completado por</th>
                @if($editable)
                    <th scope="col" class="px-4 py-3 font-semibold"><span class="sr-only">Acciones</span></th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse ($deliverables as $item)
                @php
                    $completed = ($item['status'] ?? 'pending') === 'completed';
                    $evidence = $item['evidence'] ?? null;
                    $completedAt = \App\Models\Project::toCarbon($item['completed_at'] ?? null);
                    $person = $people[$item['completed_by'] ?? ''] ?? null;
                @endphp
                <tr class="border-b border-borde align-top last:border-b-0">
                    <td class="px-4 py-3">
                        <p class="font-semibold text-texto">{{ $item['name'] }}</p>
                        <p class="mt-0.5 flex flex-wrap gap-1.5 text-xs text-texto-secundario">
                            <span>{{ ($item['mandatory'] ?? false) ? 'Obligatorio' : 'Opcional' }}</span>
                            @if(($item['origin'] ?? 'template') === 'project')
                                <span>· Añadido por el gerente</span>
                            @endif
                        </p>
                        @if(!empty($item['description']))
                            <p class="mt-1 text-xs text-texto-secundario">{{ $item['description'] }}</p>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-xs text-texto-secundario">
                        {{ collect($item['domains'] ?? [])->map(fn ($domain) => \App\Enums\PerformanceDomain::tryFrom($domain)?->label())->filter()->join(', ') }}
                    </td>
                    <td class="px-4 py-3">
                        @if($completed)
                            <span class="inline-flex items-center gap-1 rounded-full bg-primario-suave px-2.5 py-0.5 text-xs font-semibold text-primario">
                                <x-icon name="check" size="size-3.5" /> Completo
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 rounded-full border border-texto-secundario px-2.5 py-0.5 text-xs font-semibold text-texto-secundario">
                                <x-icon name="circle" size="size-3.5" /> Pendiente
                            </span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-xs">
                        @if(($evidence['type'] ?? null) === 'link')
                            <a href="{{ $evidence['url'] }}" rel="noopener noreferrer" target="_blank" class="font-medium text-primario underline">
                                Abrir enlace<span class="sr-only"> de evidencia de {{ $item['name'] }} (se abre en otra pestaña)</span>
                            </a>
                        @elseif(($evidence['type'] ?? null) === 'file')
                            <a href="{{ route('deliverables.evidence', [$project, $item['id']]) }}" class="font-medium text-primario underline">
                                {{ $evidence['original_name'] ?? 'Descargar archivo' }}
                            </a>
                        @else
                            <span class="text-texto-secundario">Sin evidencia</span>
                        @endif
                        @if(!empty($item['comment']))
                            <p class="mt-1 text-texto-secundario">{{ $item['comment'] }}</p>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-xs text-texto-secundario">
                        @if($completed)
                            {{ $person?->name ?? 'Usuario' }}
                            @if($completedAt)
                                <br><time class="font-mono" datetime="{{ $completedAt->toIso8601String() }}">{{ $completedAt->format('d/m/Y H:i') }}</time>
                            @endif
                        @else
                            Sin completar
                        @endif
                    </td>
                    @if($editable)
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap justify-end gap-2">
                                @if($completed)
                                    <form method="POST" action="{{ route('deliverables.reopen', [$project, $item['id']]) }}">
                                        @csrf
                                        <button type="submit" class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-4 text-xs font-medium text-texto hover:bg-fondo">
                                            Volver a pendiente<span class="sr-only">: {{ $item['name'] }}</span>
                                        </button>
                                    </form>
                                @elseif($phase === $project->current_phase)
                                    <button type="button" data-open-dialog="dlg-complete-{{ $item['id'] }}"
                                            class="inline-flex min-h-11 items-center rounded-full bg-primario px-4 text-xs font-semibold text-white hover:bg-primario-hover">
                                        Marcar como completo<span class="sr-only">: {{ $item['name'] }}</span>
                                    </button>
                                @endif
                                @if(($item['origin'] ?? 'template') === 'project' && ! $completed)
                                    <form method="POST" action="{{ route('deliverables.destroy', [$project, $item['id']]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex min-h-11 items-center rounded-full border border-salud-rojo bg-superficie px-4 text-xs font-medium text-salud-rojo hover:bg-salud-rojo-fondo">
                                            Quitar<span class="sr-only"> {{ $item['name'] }}</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                            @if(! $completed && $phase === $project->current_phase)
                                @include('projects.partials.complete-dialog', ['project' => $project, 'item' => $item])
                            @endif
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $editable ? 6 : 5 }}" class="px-4 py-8 text-center text-sm text-texto-secundario">
                        Esta fase no tiene entregables.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
