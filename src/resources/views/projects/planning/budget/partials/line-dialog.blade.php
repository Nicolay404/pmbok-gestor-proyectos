{{-- Alta o edición de una partida del presupuesto (FR-011). Variables: $project, $version, $activities, $categories, $mode, $line, $dialogId, $open. --}}
@php
    $own = old('_dialog') === $dialogId;
    $field = 'mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto';
    $value = fn (string $name, $fallback = '') => $own ? old($name) : ($line[$name] ?? $fallback);
    $amount = $own ? old('amount') : ($line !== null ? \App\Data\CharterData::budgetInput((int) $line['amount_cents']) : '');
    $action = $mode === 'edit' ? route('budget.lines.update', [$project, $line['id']]) : route('budget.lines.store', $project);
@endphp

<x-dialog :id="$dialogId" :title="$mode === 'edit' ? 'Editar partida' : 'Añadir partida'" :open="$open">
    <form method="POST" action="{{ $action }}" class="mt-4 space-y-4">
        @csrf
        @if($mode === 'edit') @method('PUT') @endif
        <input type="hidden" name="_dialog" value="{{ $dialogId }}">
        <input type="hidden" name="version" value="{{ $version }}">

        <div>
            <label for="{{ $dialogId }}_activity" class="block text-sm font-semibold">Actividad</label>
            <select id="{{ $dialogId }}_activity" name="activity_id" required class="{{ $field }}"
                    @if($own && $errors->has('activity_id')) aria-invalid="true" aria-describedby="{{ $dialogId }}_activity_error" @endif>
                <option value="">Elige una actividad</option>
                @foreach ($activities as $activityId => $name)
                    <option value="{{ $activityId }}" @selected((string) $value('activity_id') === (string) $activityId)>{{ $name }}</option>
                @endforeach
            </select>
            @if($own) @error('activity_id') <p id="{{ $dialogId }}_activity_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
        </div>

        <div>
            <label for="{{ $dialogId }}_category" class="block text-sm font-semibold">Categoría</label>
            <select id="{{ $dialogId }}_category" name="category" required class="{{ $field }}"
                    @if($own && $errors->has('category')) aria-invalid="true" aria-describedby="{{ $dialogId }}_category_error" @endif>
                <option value="">Elige una categoría</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->value }}" @selected($value('category') === $category->value)>{{ $category->label() }}</option>
                @endforeach
            </select>
            @if($own) @error('category') <p id="{{ $dialogId }}_category_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
        </div>

        <div>
            <label for="{{ $dialogId }}_description" class="block text-sm font-semibold">Descripción</label>
            <input id="{{ $dialogId }}_description" name="description" type="text" required maxlength="200" value="{{ $value('description') }}" class="{{ $field }}"
                   @if($own && $errors->has('description')) aria-invalid="true" aria-describedby="{{ $dialogId }}_description_error" @endif>
            @if($own) @error('description') <p id="{{ $dialogId }}_description_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
        </div>

        <div>
            <label for="{{ $dialogId }}_amount" class="block text-sm font-semibold">Monto (US$)</label>
            <input id="{{ $dialogId }}_amount" name="amount" type="text" inputmode="decimal" required placeholder="12500,00" value="{{ $amount }}" class="{{ $field }}"
                   @if($own && $errors->has('amount')) aria-invalid="true" aria-describedby="{{ $dialogId }}_amount_error" @endif>
            @if($own) @error('amount') <p id="{{ $dialogId }}_amount_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
        </div>

        <div class="flex flex-wrap justify-end gap-3 pt-2">
            <button type="button" data-close-dialog="{{ $dialogId }}" class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto hover:bg-fondo">Cancelar</button>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">{{ $mode === 'edit' ? 'Guardar cambios' : 'Añadir' }}</button>
        </div>
    </form>

    @if($mode === 'edit')
        <form method="POST" action="{{ route('budget.lines.destroy', [$project, $line['id']]) }}" class="mt-6 space-y-3 border-t border-borde pt-4">
            @csrf
            @method('DELETE')
            <input type="hidden" name="version" value="{{ $version }}">
            <p class="text-sm font-semibold text-texto">Eliminar esta partida</p>
            <p class="text-sm text-texto-secundario">Se quita del presupuesto y el total se recalcula.</p>
            <div class="flex justify-end">
                <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-salud-rojo px-5 text-sm font-semibold text-white hover:opacity-90">Eliminar definitivamente</button>
            </div>
        </form>
    @endif
</x-dialog>
