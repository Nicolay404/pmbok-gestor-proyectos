{{-- Declaración de alcance (FR-005). Variables: $project, $version, $statement. --}}
@php
    $dialogId = 'dlg-scope-statement';
    $own = old('_dialog') === $dialogId;
    $field = 'mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto';
@endphp

<x-dialog :id="$dialogId" title="Declaración de alcance">
    <form method="POST" action="{{ route('scope.statement', $project) }}" class="mt-4 space-y-4">
        @csrf
        @method('PUT')
        <input type="hidden" name="_dialog" value="{{ $dialogId }}">
        <input type="hidden" name="version" value="{{ $version }}">

        @foreach (['included' => 'Qué incluye el proyecto', 'excluded' => 'Qué queda fuera'] as $name => $label)
            <div>
                <label for="statement_{{ $name }}" class="block text-sm font-semibold">{{ $label }}</label>
                <textarea id="statement_{{ $name }}" name="{{ $name }}" rows="4" maxlength="4000" class="{{ $field }}"
                          @if($own && $errors->has($name)) aria-invalid="true" aria-describedby="statement_{{ $name }}_error" @endif>{{ $own ? old($name) : ($statement[$name] ?? '') }}</textarea>
                @if($own) @error($name) <p id="statement_{{ $name }}_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            </div>
        @endforeach

        <div class="flex flex-wrap justify-end gap-3 pt-2">
            <button type="button" data-close-dialog="{{ $dialogId }}" class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto hover:bg-fondo">Cancelar</button>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">Guardar declaración</button>
        </div>
    </form>
</x-dialog>
