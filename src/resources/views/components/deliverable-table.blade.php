{{-- Entregables de una fase (los "archivos" de la carpeta). Las acciones dependen de la Policy y de la fase. --}}
@props(['project', 'phase', 'deliverables', 'people', 'editable' => false])

<section aria-labelledby="fase-titulo" class="table-region">
    <table class="w-full min-w-[720px] border-collapse text-left text-sm">
        <caption class="sr-only">Entregables de la fase {{ $phase->label() }}</caption>
        <thead>
            <tr class="border-b border-borde bg-fondo/70 text-xs font-semibold text-texto-secundario">
                <th scope="col" class="px-4 py-3 font-semibold">Entregable</th>
                <th scope="col" class="px-4 py-3 font-semibold">Dominios PMBOK 7</th>
                <th scope="col" class="px-4 py-3 font-semibold">Estado</th>
                <th scope="col" class="px-4 py-3 font-semibold">Evidencia</th>
                <th scope="col" class="px-4 py-3 font-semibold">Completado por</th>
                @if($editable)
                    <th scope="col" class="px-4 py-3 text-right font-semibold"><span class="sr-only">Acciones</span></th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse ($deliverables as $item)
                @php
                    $completed = ($item['status'] ?? 'pending') === 'completed';
                    $managed = ($item['key'] ?? null) !== null ? config('deliverables.managed_keys.'.$item['key']) : null;
                    $mandatory = (bool) ($item['mandatory'] ?? false);
                    $evidence = $item['evidence'] ?? null;
                    $completedAt = \App\Models\Project::toCarbon($item['completed_at'] ?? null);
                    $person = $people[$item['completed_by'] ?? ''] ?? null;
                    $personName = $person?->name ?? 'Usuario';
                    $personInitials = collect(preg_split('/\s+/', trim($personName)) ?: [])
                        ->filter()
                        ->take(2)
                        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                        ->join('');
                    $domainLabels = collect($item['domains'] ?? [])
                        ->map(fn ($domain) => \App\Enums\PerformanceDomain::tryFrom($domain)?->label())
                        ->filter();
                @endphp
                <tr class="anim-stagger border-b border-borde align-top transition-colors duration-150 hover:bg-primario-suave/25 last:border-b-0"
                    style="--stagger: {{ $loop->index }};">
                    <td class="px-4 py-3.5">
                        <div class="flex items-start gap-2.5">
                            <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-xl {{ $completed ? 'bg-primario-suave text-primario' : 'bg-fondo text-texto-secundario' }}" aria-hidden="true">
                                <x-icon name="file-text" size="size-4" />
                            </span>
                            <div class="min-w-0">
                                <p class="font-semibold text-texto">{{ $item['name'] }}</p>
                                <div class="mt-1 flex flex-wrap items-center gap-1.5 text-xs">
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 font-medium {{ $mandatory ? 'bg-primario-suave text-primario' : 'bg-fondo text-texto-secundario' }}">
                                        {{ $mandatory ? 'Obligatorio' : 'Opcional' }}
                                    </span>
                                    @if(($item['origin'] ?? 'template') === 'project')
                                        <span class="text-texto-secundario">Añadido por el gerente</span>
                                    @endif
                                </div>
                                @if(!empty($item['description']))
                                    <p class="mt-1.5 text-xs text-texto-secundario">{{ $item['description'] }}</p>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3.5">
                        @if($domainLabels->isNotEmpty())
                            <div class="flex flex-wrap gap-1">
                                @foreach ($domainLabels as $domainLabel)
                                    <span class="inline-flex rounded-full border border-borde bg-fondo px-2 py-0.5 text-xs text-texto-secundario">
                                        {{ $domainLabel }}
                                    </span>
                                @endforeach
                            </div>
                        @else
                            <span class="text-xs text-texto-secundario">Sin dominio</span>
                        @endif
                    </td>
                    <td class="px-4 py-3.5">
                        @if($completed)
                            <span class="inline-flex items-center gap-1 rounded-full bg-salud-verde-fondo px-2.5 py-0.5 text-xs font-semibold text-salud-verde">
                                <x-icon name="check" size="size-3.5" /> Completo
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 rounded-full border border-texto-secundario bg-superficie px-2.5 py-0.5 text-xs font-semibold text-texto-secundario">
                                <x-icon name="circle" size="size-3.5" /> Pendiente
                            </span>
                        @endif
                    </td>
                    <td class="px-4 py-3.5 text-xs">
                        @if(($evidence['type'] ?? null) === 'link')
                            <a href="{{ $evidence['url'] }}" rel="noopener noreferrer" target="_blank"
                               class="inline-flex items-center gap-1 font-medium text-primario underline">
                                <x-icon name="paperclip" size="size-3.5" />
                                <span>Abrir enlace<span class="sr-only"> de evidencia de {{ $item['name'] }} (se abre en otra pestaña)</span></span>
                            </a>
                        @elseif(($evidence['type'] ?? null) === 'file')
                            <a href="{{ route('deliverables.evidence', [$project, $item['id']]) }}"
                               class="inline-flex items-center gap-1 font-medium text-primario underline">
                                <x-icon name="paperclip" size="size-3.5" />
                                <span>{{ $evidence['original_name'] ?? 'Descargar archivo' }}</span>
                            </a>
                        @else
                            <span class="text-texto-secundario">Sin evidencia</span>
                        @endif
                        @if(!empty($item['comment']))
                            <p class="mt-1 text-texto-secundario">{{ $item['comment'] }}</p>
                        @endif
                    </td>
                    <td class="px-4 py-3.5 text-xs text-texto-secundario">
                        @if($completed)
                            <div class="flex items-center gap-2">
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-primario-suave text-[10px] font-bold text-primario" aria-hidden="true">
                                    {{ $personInitials }}
                                </span>
                                <div>
                                    <span class="font-medium text-texto">{{ $personName }}</span>
                                    @if($completedAt)
                                        <time class="block font-mono text-[11px] text-texto-secundario" datetime="{{ $completedAt->toIso8601String() }}">
                                            {{ $completedAt->format('d/m/Y H:i') }}
                                        </time>
                                    @endif
                                </div>
                            </div>
                        @else
                            <span>Sin completar</span>
                        @endif
                    </td>
                    @if($editable)
                        <td class="px-4 py-3.5">
                            <div class="flex flex-wrap justify-end gap-2">
                                @if($managed)
                                    {{-- Se completa desde su artefacto (spec 004, FR-016). --}}
                                    <a href="{{ route($managed['route'], $project) }}"
                                       class="inline-flex min-h-11 items-center gap-1.5 rounded-full border border-texto-secundario bg-superficie px-4 text-xs font-medium text-texto no-underline transition hover:bg-fondo">
                                        {{ $managed['link'] }}<span class="sr-only">: {{ $item['name'] }}</span>
                                        <x-icon name="chevron-right" size="size-3.5" />
                                    </a>
                                @elseif($completed)
                                    <form method="POST" action="{{ route('deliverables.reopen', [$project, $item['id']]) }}">
                                        @csrf
                                        <button type="submit" class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-4 text-xs font-medium text-texto transition hover:bg-fondo">
                                            Volver a pendiente<span class="sr-only">: {{ $item['name'] }}</span>
                                        </button>
                                    </form>
                                @elseif($phase === $project->current_phase)
                                    <button type="button" data-open-dialog="dlg-complete-{{ $item['id'] }}"
                                            class="inline-flex min-h-11 items-center rounded-full bg-primario px-4 text-xs font-semibold text-white transition hover:bg-primario-hover">
                                        Marcar como completo<span class="sr-only">: {{ $item['name'] }}</span>
                                    </button>
                                @endif
                                @if(($item['origin'] ?? 'template') === 'project' && ! $completed)
                                    <form method="POST" action="{{ route('deliverables.destroy', [$project, $item['id']]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex min-h-11 items-center rounded-full border border-salud-rojo bg-superficie px-4 text-xs font-medium text-salud-rojo transition hover:bg-salud-rojo-fondo">
                                            Quitar<span class="sr-only"> {{ $item['name'] }}</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                            @if(! $managed && ! $completed && $phase === $project->current_phase)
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
</section>
