{{-- Alta o edición de un criterio de calidad y de aceptación (FR-022). Variables: $project, $scopeLabels, $mode, $criterion, $dialogId, $open. --}}
@php
    $own = old('_dialog') === $dialogId;
    $field = 'mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto';
    $value = fn (string $name, $fallback = '') => $own ? old($name) : ($criterion?->{$name} ?? $fallback);
    $action = $mode === 'edit' ? route('quality.update', [$project, $criterion]) : route('quality.store', $project);
@endphp

<x-dialog :id="$dialogId" :title="$mode === 'edit' ? 'Editar criterio' : 'Añadir criterio'" :open="$open">
    <form method="POST" action="{{ $action }}" class="mt-4 space-y-4">
        @csrf
        @if($mode === 'edit') @method('PUT') @endif
        <input type="hidden" name="_dialog" value="{{ $dialogId }}">

        <div>
            <label for="{{ $dialogId }}_scope" class="block text-sm font-semibold">Aplica a (opcional)</label>
            <select id="{{ $dialogId }}_scope" name="scope_item_id" class="{{ $field }}"
                    @if($own && $errors->has('scope_item_id')) aria-invalid="true" aria-describedby="{{ $dialogId }}_scope_error" @endif>
                <option value="">Proyecto en general</option>
                @foreach ($scopeLabels as $scopeId => $label)
                    <option value="{{ $scopeId }}" @selected((string) $value('scope_item_id') === (string) $scopeId)>{{ $label }}</option>
                @endforeach
            </select>
            @if($own) @error('scope_item_id') <p id="{{ $dialogId }}_scope_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
        </div>

        <div>
            <label for="{{ $dialogId }}_description" class="block text-sm font-semibold">Criterio</label>
            <textarea id="{{ $dialogId }}_description" name="description" rows="3" required maxlength="500" class="{{ $field }}"
                      @if($own && $errors->has('description')) aria-invalid="true" aria-describedby="{{ $dialogId }}_description_error" @endif>{{ $value('description') }}</textarea>
            @if($own) @error('description') <p id="{{ $dialogId }}_description_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
        </div>

        <div>
            <label for="{{ $dialogId }}_metric" class="block text-sm font-semibold">Métrica u objetivo</label>
            <input id="{{ $dialogId }}_metric" name="metric" type="text" required maxlength="300" value="{{ $value('metric') }}" class="{{ $field }}"
                   @if($own && $errors->has('metric')) aria-invalid="true" aria-describedby="{{ $dialogId }}_metric_error" @endif>
            @if($own) @error('metric') <p id="{{ $dialogId }}_metric_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
        </div>

        <div>
            <label for="{{ $dialogId }}_verification" class="block text-sm font-semibold">Cómo se verificará</label>
            <input id="{{ $dialogId }}_verification" name="verification_method" type="text" required maxlength="300" value="{{ $value('verification_method') }}" class="{{ $field }}"
                   @if($own && $errors->has('verification_method')) aria-invalid="true" aria-describedby="{{ $dialogId }}_verification_error" @endif>
            @if($own) @error('verification_method') <p id="{{ $dialogId }}_verification_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
        </div>

        <div class="flex flex-wrap justify-end gap-3 pt-2">
            <button type="button" data-close-dialog="{{ $dialogId }}" class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto hover:bg-fondo">Cancelar</button>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">{{ $mode === 'edit' ? 'Guardar cambios' : 'Añadir' }}</button>
        </div>
    </form>

    @if($mode === 'edit')
        <form method="POST" action="{{ route('quality.destroy', [$project, $criterion]) }}" class="mt-6 space-y-3 border-t border-borde pt-4">
            @csrf
            @method('DELETE')
            <p class="text-sm font-semibold text-texto">Eliminar este criterio</p>
            <p class="text-sm text-texto-secundario">Se quita de la lista. Queda constancia en la auditoría.</p>
            <div class="flex justify-end">
                <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-salud-rojo px-5 text-sm font-semibold text-white hover:opacity-90">Eliminar definitivamente</button>
            </div>
        </form>
    @endif
</x-dialog>
