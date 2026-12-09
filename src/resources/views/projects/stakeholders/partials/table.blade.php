{{-- Tabla del registro: también es la alternativa textual de la matriz (FR-007). Variables: $project, $stakeholders, $sponsorId. --}}
@php
    $base = 'inline-flex min-h-11 items-center gap-1 rounded-full border bg-superficie px-3 text-xs font-medium';
    $action = $base.' border-borde text-texto hover:bg-fondo';
    $danger = $base.' border-salud-rojo text-salud-rojo hover:bg-salud-rojo-fondo';
@endphp

<section aria-labelledby="interesados-titulo" class="table-region overflow-hidden rounded-tarjeta border border-borde">
    <table class="w-full min-w-[960px] border-collapse text-left text-sm">
        <caption class="sr-only">Interesados del proyecto {{ $project->name }}</caption>
        <thead>
            <tr class="border-b border-borde bg-fondo/70 text-xs font-semibold text-texto-secundario">
                <th scope="col" class="px-4 py-3">Nombre</th>
                <th scope="col" class="px-4 py-3">Rol</th>
                <th scope="col" class="px-4 py-3">Organización</th>
                <th scope="col" class="px-4 py-3 text-center">Poder</th>
                <th scope="col" class="px-4 py-3 text-center">Interés</th>
                <th scope="col" class="px-4 py-3">Cuadrante</th>
                <th scope="col" class="px-4 py-3">Estrategia</th>
                <th scope="col" class="px-4 py-3">Estado</th>
                <th scope="col" class="px-4 py-3 text-right"><span class="sr-only">Acciones</span></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($stakeholders as $stakeholder)
                @php
                    $key = (string) $stakeholder->getKey();
                    $isSponsor = $sponsorId !== null && $sponsorId === $key;
                @endphp
                <tr id="interesado-{{ $key }}" class="anim-stagger border-b border-borde align-top transition-colors duration-150 hover:bg-primario-suave/25 last:border-b-0 {{ $stakeholder->isActive() ? '' : 'bg-fondo/50 text-texto-secundario' }}" style="--stagger: {{ $loop->index }};">
                    <th scope="row" class="px-4 py-3.5 font-semibold text-texto">
                        <span>{{ $stakeholder->name }}</span>
                        @if($isSponsor)
                            <span class="ml-1.5 inline-flex items-center gap-1 rounded-full border border-primario bg-primario-suave px-2 py-0.5 text-[11px] font-semibold text-primario">
                                <x-icon name="shield" size="size-3" />
                                <span>Sponsor</span>
                            </span>
                        @endif
                        @if($stakeholder->email)
                            <span class="mt-0.5 block text-xs font-normal text-texto-secundario">{{ $stakeholder->email }}</span>
                        @endif
                    </th>
                    <td class="px-4 py-3.5">{{ $stakeholder->role }}</td>
                    <td class="px-4 py-3.5">{{ $stakeholder->organization ?? 'Sin organización' }}</td>
                    <td class="px-4 py-3.5 text-center font-mono">{{ $stakeholder->power }}</td>
                    <td class="px-4 py-3.5 text-center font-mono">{{ $stakeholder->interest }}</td>
                    <td class="px-4 py-3.5">{{ $stakeholder->quadrant->label() }}</td>
                    <td class="max-w-xs px-4 py-3.5 text-texto-secundario">{{ $stakeholder->engagement_strategy }}</td>
                    <td class="px-4 py-3.5">
                        @if($stakeholder->isActive())
                            <span class="inline-flex items-center gap-1 text-salud-verde"><x-icon name="check-circle" size="size-4" /><span>Activo</span></span>
                        @else
                            <span class="inline-flex items-center gap-1"><x-icon name="pause" size="size-4" /><span>Inactivo</span></span>
                            @if($stakeholder->deactivated_on)
                                <span class="block text-xs">desde <time datetime="{{ $stakeholder->deactivated_on->toDateString() }}">{{ $stakeholder->deactivated_on->format('d/m/Y') }}</time></span>
                            @endif
                            @if($stakeholder->deactivation_reason)
                                <span class="block text-xs">{{ $stakeholder->deactivation_reason }}</span>
                            @endif
                        @endif
                    </td>
                    <td class="px-4 py-3.5">
                        @can('update', $stakeholder)
                            <div class="flex flex-wrap justify-end gap-1.5">
                                <button type="button" data-open-dialog="dlg-stakeholder-edit-{{ $key }}" class="{{ $action }}">
                                    Editar<span class="sr-only"> a {{ $stakeholder->name }}</span>
                                </button>
                                @if($stakeholder->isActive())
                                    <button type="button" data-open-dialog="dlg-stakeholder-deactivate-{{ $key }}" class="{{ $action }}">
                                        Desactivar<span class="sr-only"> a {{ $stakeholder->name }}</span>
                                    </button>
                                @else
                                    <form method="POST" action="{{ route('stakeholders.reactivate', [$project, $stakeholder]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="{{ $action }}">Reactivar<span class="sr-only"> a {{ $stakeholder->name }}</span></button>
                                    </form>
                                @endif
                                @unless($stakeholder->used)
                                    <button type="button" data-open-dialog="dlg-stakeholder-delete-{{ $key }}" class="{{ $danger }}">
                                        Eliminar<span class="sr-only"> a {{ $stakeholder->name }}</span>
                                    </button>
                                @endunless
                            </div>
                        @endcan
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</section>
