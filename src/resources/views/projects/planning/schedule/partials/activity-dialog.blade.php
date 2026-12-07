{{-- Alta o edición de una actividad o un hito (FR-007, FR-008). Variables: $project, $version, $rows, $scopeOptions, $mode, $milestone, $activity, $dialogId, $open. --}}
@php
    $own = old('_dialog') === $dialogId;
    $field = 'mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto';
    $value = fn (string $name, $fallback = '') => $own ? old($name) : ($activity[$name] ?? $fallback);
    $dateOf = fn (string $name) => $own ? old($name) : ($activity[$name] ?? null)?->toDateString();
    $selectedPreds = $own ? (array) old('predecessor_ids', []) : ($activity['predecessor_ids'] ?? []);
    $title = ($mode === 'edit' ? 'Editar ' : 'Añadir ').($milestone ? 'hito' : 'actividad');
    $action = $mode === 'edit' ? route('schedule.activities.update', [$project, $activity['id']]) : route('schedule.activities.store', $project);
    $otherRows = collect($rows)->reject(fn (array $row): bool => $activity !== null && $row['id'] === $activity['id']);
@endphp

<x-dialog :id="$dialogId" :title="$title" :open="$open">
    <form method="POST" action="{{ $action }}" class="mt-4 space-y-4">
        @csrf
        @if($mode === 'edit') @method('PUT') @endif
        <input type="hidden" name="_dialog" value="{{ $dialogId }}">
        <input type="hidden" name="version" value="{{ $version }}">
        <input type="hidden" name="is_milestone" value="{{ $milestone ? 1 : 0 }}">

        <div>
            <label for="{{ $dialogId }}_name" class="block text-sm font-semibold">Nombre</label>
            <input id="{{ $dialogId }}_name" name="name" type="text" required maxlength="160" value="{{ $value('name') }}" class="{{ $field }}"
                   @if($own && $errors->has('name')) aria-invalid="true" aria-describedby="{{ $dialogId }}_name_error" @endif>
            @if($own) @error('name') <p id="{{ $dialogId }}_name_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
        </div>

        <div class="grid gap-4 {{ $milestone ? '' : 'sm:grid-cols-2' }}">
            <div>
                <label for="{{ $dialogId }}_start" class="block text-sm font-semibold">{{ $milestone ? 'Fecha del hito' : 'Inicio' }}</label>
                <input id="{{ $dialogId }}_start" name="start" type="date" required value="{{ $dateOf('start') }}" class="{{ $field }}"
                       @if($own && $errors->has('start')) aria-invalid="true" aria-describedby="{{ $dialogId }}_start_error" @endif>
                @if($own) @error('start') <p id="{{ $dialogId }}_start_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            </div>
            @unless($milestone)
                <div>
                    <label for="{{ $dialogId }}_end" class="block text-sm font-semibold">Fin</label>
                    <input id="{{ $dialogId }}_end" name="end" type="date" required value="{{ $dateOf('end') }}" class="{{ $field }}"
                           @if($own && $errors->has('end')) aria-invalid="true" aria-describedby="{{ $dialogId }}_end_error" @endif>
                    @if($own) @error('end') <p id="{{ $dialogId }}_end_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
                </div>
            @endunless
        </div>

        <div>
            <label for="{{ $dialogId }}_scope" class="block text-sm font-semibold">Elemento de alcance (opcional)</label>
            <select id="{{ $dialogId }}_scope" name="scope_item_id" class="{{ $field }}">
                <option value="">Sin elemento de alcance</option>
                @foreach ($scopeOptions as $scopeId => $label)
                    <option value="{{ $scopeId }}" @selected((string) $value('scope_item_id') === (string) $scopeId)>{{ $label }}</option>
                @endforeach
            </select>
            @if($own) @error('scope_item_id') <p class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
        </div>

        @if($otherRows->isNotEmpty())
            <fieldset>
                <legend class="text-sm font-semibold">Depende de (fin a inicio, opcional)</legend>
                <div class="mt-2 grid max-h-48 gap-1 overflow-y-auto sm:grid-cols-2">
                    @foreach ($otherRows as $other)
                        <label for="{{ $dialogId }}_pred_{{ $other['id'] }}" class="inline-flex min-h-11 items-center gap-2 text-sm">
                            <input id="{{ $dialogId }}_pred_{{ $other['id'] }}" type="checkbox" name="predecessor_ids[]" value="{{ $other['id'] }}"
                                   @checked(in_array($other['id'], $selectedPreds, true))>
                            <span>{{ $other['name'] }} <span class="font-mono text-xs text-texto-secundario">({{ $other['end']->format('d/m/Y') }})</span></span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endif

        <div class="flex flex-wrap justify-end gap-3 pt-2">
            <button type="button" data-close-dialog="{{ $dialogId }}" class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto hover:bg-fondo">Cancelar</button>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">{{ $mode === 'edit' ? 'Guardar cambios' : 'Añadir' }}</button>
        </div>
    </form>

    @if($mode === 'edit')
        <form method="POST" action="{{ route('schedule.activities.destroy', [$project, $activity['id']]) }}" class="mt-6 space-y-3 border-t border-borde pt-4">
            @csrf
            @method('DELETE')
            <input type="hidden" name="version" value="{{ $version }}">
            <p class="text-sm font-semibold text-texto">Eliminar {{ $milestone ? 'este hito' : 'esta actividad' }}</p>
            <p class="text-sm text-texto-secundario">Se quita del cronograma. No se puede eliminar una actividad con partidas del presupuesto ni una que sea predecesora de otra.</p>
            <div class="flex justify-end">
                <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-salud-rojo px-5 text-sm font-semibold text-white hover:opacity-90">Eliminar definitivamente</button>
            </div>
        </form>
    @endif
</x-dialog>
