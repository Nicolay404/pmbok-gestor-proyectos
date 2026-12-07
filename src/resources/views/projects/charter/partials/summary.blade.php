{{-- Acta en solo lectura. Variables: $charter (no nulo), $sponsor. --}}
@php
    $empty = 'Sin completar';
@endphp

<dl class="mt-6 grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <dt class="text-sm font-semibold text-texto-secundario">Objetivo</dt>
        <dd class="mt-1 whitespace-pre-line text-texto">{{ $charter->objective ?? $empty }}</dd>
    </div>
    <div>
        <dt class="text-sm font-semibold text-texto-secundario">Justificación del negocio</dt>
        <dd class="mt-1 whitespace-pre-line text-texto">{{ $charter->business_justification ?? $empty }}</dd>
    </div>
    <div>
        <dt class="text-sm font-semibold text-texto-secundario">Alcance de alto nivel</dt>
        <dd class="mt-1 whitespace-pre-line text-texto">{{ $charter->high_level_scope ?? $empty }}</dd>
    </div>
    <div>
        <dt class="text-sm font-semibold text-texto-secundario">Presupuesto preliminar</dt>
        <dd class="mt-1 font-mono text-texto">{{ $charter->preliminary_budget_cents !== null ? \App\Data\CharterData::formatBudget($charter->preliminary_budget_cents) : $empty }}</dd>
    </div>
    <div>
        <dt class="text-sm font-semibold text-texto-secundario">Fechas preliminares</dt>
        <dd class="mt-1 text-texto">
            @if($charter->preliminary_start && $charter->preliminary_end)
                <time datetime="{{ $charter->preliminary_start->toDateString() }}">{{ $charter->preliminary_start->format('d/m/Y') }}</time>
                al
                <time datetime="{{ $charter->preliminary_end->toDateString() }}">{{ $charter->preliminary_end->format('d/m/Y') }}</time>
            @else
                {{ $empty }}
            @endif
        </dd>
    </div>
    <div>
        <dt class="text-sm font-semibold text-texto-secundario">Sponsor</dt>
        <dd class="mt-1 text-texto">{{ $sponsor ? $sponsor->name.' ('.$sponsor->role.')' : $empty }}</dd>
    </div>
    @foreach (['assumptions' => 'Supuestos', 'constraints' => 'Restricciones'] as $name => $label)
        <div>
            <dt class="text-sm font-semibold text-texto-secundario">{{ $label }}</dt>
            <dd class="mt-1 text-texto">
                @if(($charter->{$name} ?? []) === [])
                    {{ $empty }}
                @else
                    <ul class="list-disc space-y-1 pl-5">
                        @foreach ($charter->{$name} as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                @endif
            </dd>
        </div>
    @endforeach
</dl>
