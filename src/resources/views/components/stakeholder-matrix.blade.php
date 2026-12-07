{{--
    Matriz de poder e interés (research R8): cuadrícula de 2 x 2 con una sección por cuadrante.
    Se recorre como encabezados y listas; la posición y el color no son la única pista. La vista Tabla es la alternativa textual (FR-007).
--}}
@props(['project', 'stakeholders', 'showInactive' => false])

@php
    $groups = collect(\App\Enums\StakeholderQuadrant::matrixOrder())
        ->mapWithKeys(fn ($quadrant) => [$quadrant->value => collect()]);
    foreach ($stakeholders as $stakeholder) {
        $groups[$stakeholder->quadrant->value]->push($stakeholder);
    }
    $tableUrl = route('stakeholders.index', [$project, ...array_filter(['inactivos' => $showInactive ? 1 : null])]);
@endphp

<div {{ $attributes->merge(['class' => 'space-y-3']) }}>
    <h3 class="text-base font-semibold text-texto">Matriz de poder e interés</h3>
    <p class="text-sm text-texto-secundario">Arriba, poder alto (4 o 5); a la derecha, interés alto (4 o 5).</p>

    <div class="grid grid-cols-[auto_1fr] gap-3">
        <p class="flex items-center justify-center text-xs font-semibold uppercase tracking-wide text-texto-secundario [writing-mode:vertical-rl] rotate-180" aria-hidden="true">Poder</p>

        <div class="grid gap-3 sm:grid-cols-2">
            @foreach (\App\Enums\StakeholderQuadrant::matrixOrder() as $quadrant)
                @php
                    $items = $groups[$quadrant->value]->sortByDesc(fn ($stakeholder) => $stakeholder->power + $stakeholder->interest)->values();
                    $headingId = 'cuadrante-'.$quadrant->value;
                @endphp
                <section aria-labelledby="{{ $headingId }}" class="rounded-tarjeta border border-borde bg-fondo/40 p-4">
                    <h4 id="{{ $headingId }}" class="font-semibold text-texto">{{ $quadrant->label() }}</h4>
                    <p class="text-xs text-texto-secundario">{{ $quadrant->suggestion() }}</p>

                    @if($items->isEmpty())
                        <p class="mt-3 text-sm text-texto-secundario">Sin interesados en este cuadrante.</p>
                    @else
                        <ul class="mt-3 space-y-1.5">
                            @foreach ($items as $stakeholder)
                                <li>
                                    <a href="{{ $tableUrl }}#interesado-{{ $stakeholder->getKey() }}"
                                       class="flex min-h-11 items-center justify-between gap-3 rounded-xl border border-borde bg-superficie px-3 py-2 text-sm no-underline transition hover:bg-fondo {{ $stakeholder->isActive() ? 'text-texto' : 'text-texto-secundario' }}">
                                        <span>
                                            <span class="font-medium">{{ $stakeholder->name }}</span>
                                            @unless($stakeholder->isActive())<span class="text-xs"> (inactivo)</span>@endunless
                                            <span class="block text-xs text-texto-secundario">{{ $stakeholder->role }}</span>
                                        </span>
                                        <span class="shrink-0 font-mono text-xs text-texto-secundario">
                                            <span aria-hidden="true">P{{ $stakeholder->power }} · I{{ $stakeholder->interest }}</span>
                                            <span class="sr-only">poder {{ $stakeholder->power }}, interés {{ $stakeholder->interest }}</span>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach
        </div>

        <span aria-hidden="true"></span>
        <p class="text-center text-xs font-semibold uppercase tracking-wide text-texto-secundario" aria-hidden="true">Interés</p>
    </div>
</div>
