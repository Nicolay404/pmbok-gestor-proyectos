{{-- Formulario del borrador del acta (FR-009). Si volvió con error, conserva lo escrito. Variables: $project, $charter, $candidates. --}}
@php
    $field = 'mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto';
    $useOld = old('_dialog') === null && session()->hasOldInput();
    $value = fn (string $name, mixed $default) => $useOld ? old($name) : $default;
    $start = $charter?->preliminary_start ?? $project->planned_start;
    $end = $charter?->preliminary_end ?? $project->planned_end;
    $error = fn (string $name) => $errors->has($name) ? 'aria-invalid=true aria-describedby='.$name.'_error' : '';
    $texts = [
        'objective' => ['Objetivo', 2000, 3],
        'business_justification' => ['Justificación del negocio', 4000, 4],
        'high_level_scope' => ['Alcance de alto nivel', 4000, 4],
    ];
@endphp

<form method="POST" action="{{ route('charter.update', $project) }}" class="mt-6 space-y-5">
    @csrf
    @method('PUT')
    <input type="hidden" name="version" value="{{ $value('version', $charter?->version ?? 0) }}">

    @foreach ($texts as $name => [$label, $max, $rows])
        <div>
            <label for="charter_{{ $name }}" class="block text-sm font-semibold">{{ $label }}</label>
            <textarea id="charter_{{ $name }}" name="{{ $name }}" rows="{{ $rows }}" maxlength="{{ $max }}" class="{{ $field }}" {!! $error($name) !!}>{{ $value($name, $charter?->{$name}) }}</textarea>
            @error($name) <p id="{{ $name }}_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror
        </div>
    @endforeach

    <div class="grid gap-4 sm:grid-cols-3">
        <div>
            <label for="charter_preliminary_budget" class="block text-sm font-semibold">Presupuesto preliminar (US$)</label>
            <input id="charter_preliminary_budget" name="preliminary_budget" type="text" inputmode="decimal" placeholder="12500,00"
                   value="{{ $value('preliminary_budget', \App\Data\CharterData::budgetInput($charter?->preliminary_budget_cents)) }}"
                   class="{{ $field }}" {!! $error('preliminary_budget') !!}>
            @error('preliminary_budget') <p id="preliminary_budget_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="charter_preliminary_start" class="block text-sm font-semibold">Inicio preliminar</label>
            <input id="charter_preliminary_start" name="preliminary_start" type="date"
                   value="{{ $value('preliminary_start', $start?->toDateString()) }}" class="{{ $field }}" {!! $error('preliminary_start') !!}>
            @error('preliminary_start') <p id="preliminary_start_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="charter_preliminary_end" class="block text-sm font-semibold">Fin preliminar</label>
            <input id="charter_preliminary_end" name="preliminary_end" type="date"
                   value="{{ $value('preliminary_end', $end?->toDateString()) }}" class="{{ $field }}" {!! $error('preliminary_end') !!}>
            @error('preliminary_end') <p id="preliminary_end_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror
        </div>
    </div>

    <div>
        <label for="charter_sponsor_id" class="block text-sm font-semibold">Sponsor</label>
        @if($candidates->isEmpty())
            <p class="mt-1.5 text-sm text-texto-secundario">
                No hay interesados activos. <a href="{{ route('stakeholders.index', $project) }}" class="font-medium text-primario underline">Registra al sponsor</a> para poder elegirlo.
            </p>
            <input type="hidden" name="sponsor_id" value="">
        @else
            <select id="charter_sponsor_id" name="sponsor_id" class="{{ $field }}" {!! $error('sponsor_id') !!}>
                <option value="">Sin sponsor todavía</option>
                @foreach ($candidates as $candidate)
                    <option value="{{ $candidate->getKey() }}" @selected((string) $value('sponsor_id', $charter?->sponsor_id) === (string) $candidate->getKey())>
                        {{ $candidate->name }} ({{ $candidate->role }})
                    </option>
                @endforeach
            </select>
        @endif
        @error('sponsor_id') <p id="sponsor_id_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        @foreach (['assumptions' => 'Supuestos', 'constraints' => 'Restricciones'] as $name => $label)
            <div>
                <label for="charter_list_{{ $name }}" class="block text-sm font-semibold">{{ $label }}</label>
                <p id="{{ $name }}_hint" class="text-xs text-texto-secundario">Uno por línea, hasta 20 de 300 caracteres.</p>
                <textarea id="charter_list_{{ $name }}" name="{{ $name }}" rows="5" aria-describedby="{{ $name }}_hint" class="{{ $field }}" {!! $error($name) !!}>{{ $value($name, implode("\n", $charter?->{$name} ?? [])) }}</textarea>
                @error($name) <p id="{{ $name }}_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror
            </div>
        @endforeach
    </div>

    <div class="flex justify-end">
        <button type="submit" class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-5 text-sm font-semibold text-white transition hover:bg-primario-hover">
            <x-icon name="check" size="size-4" />
            <span>Guardar borrador</span>
        </button>
    </div>
</form>
