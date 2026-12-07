{{-- Añadir un entregable opcional a la fase actual o futura (FR-008a). Variables: $project, $phase, $domains. --}}
@php
    $dialogId = 'dlg-optional';
    $field = 'mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto';
    $own = old('_dialog') === $dialogId;
    $phases = array_filter(\App\Enums\Phase::ordered(), fn ($candidate) => ! $candidate->isBefore($project->current_phase));
    $selectedDomains = $own ? (array) old('domains', []) : [];
@endphp

<x-dialog :id="$dialogId" title="Añadir entregable opcional">
    <p class="mt-2 text-sm text-texto-secundario">Los opcionales adaptan el proceso a tu proyecto y no bloquean el avance de fase.</p>

    <form method="POST" action="{{ route('deliverables.store', $project) }}" class="mt-4 space-y-4">
        @csrf
        <input type="hidden" name="_dialog" value="{{ $dialogId }}">

        <div>
            <label for="optional_phase" class="block text-sm font-semibold">Fase</label>
            <select id="optional_phase" name="phase" required autofocus class="{{ $field }}">
                @foreach ($phases as $candidate)
                    <option value="{{ $candidate->value }}" @selected(($own ? old('phase') : $phase->value) === $candidate->value)>{{ $candidate->label() }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="optional_name" class="block text-sm font-semibold">Nombre</label>
            <input id="optional_name" name="name" type="text" required minlength="3" maxlength="120"
                   value="{{ $own ? old('name') : '' }}" class="{{ $field }}">
        </div>

        <div>
            <label for="optional_description" class="block text-sm font-semibold">Descripción (opcional)</label>
            <textarea id="optional_description" name="description" rows="2" maxlength="1000" class="{{ $field }}">{{ $own ? old('description') : '' }}</textarea>
        </div>

        <fieldset>
            <legend class="text-sm font-semibold">Dominios de desempeño PMBOK 7 (al menos uno)</legend>
            <div class="mt-2 grid gap-1 sm:grid-cols-2">
                @foreach ($domains as $domain)
                    <label class="inline-flex min-h-11 items-center gap-2 text-sm">
                        <input type="checkbox" name="domains[]" value="{{ $domain->value }}" @checked(in_array($domain->value, $selectedDomains, true))>
                        <span>{{ $domain->label() }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div class="flex flex-wrap justify-end gap-3 pt-2">
            <button type="button" data-close-dialog="{{ $dialogId }}"
                    class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto hover:bg-fondo">
                Cancelar
            </button>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">
                Añadir entregable
            </button>
        </div>
    </form>
</x-dialog>
