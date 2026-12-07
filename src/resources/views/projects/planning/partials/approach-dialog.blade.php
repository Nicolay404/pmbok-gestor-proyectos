{{-- Elegir o cambiar el enfoque de desarrollo (FR-001, FR-002). Variables: $project, $plan, $approaches. --}}
@php
    $dialogId = 'dlg-approach';
    $own = old('_dialog') === $dialogId;
    $field = 'mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto';
    $selected = $own ? old('approach') : $plan?->approach?->value;
    $wbsCount = collect($plan?->scope_items ?? [])->where('kind', 'wbs')->count();
    $backlogCount = collect($plan?->scope_items ?? [])->where('kind', 'backlog')->count();
@endphp

<x-dialog :id="$dialogId" title="Enfoque de desarrollo">
    <p class="mt-2 text-sm text-texto-secundario">Cambiar el enfoque no borra nada: lo que el nuevo enfoque no usa se conserva.</p>

    <form method="POST" action="{{ route('planning.approach', $project) }}" class="mt-4 space-y-4">
        @csrf
        @method('PUT')
        <input type="hidden" name="_dialog" value="{{ $dialogId }}">
        <input type="hidden" name="version" value="{{ $plan?->version ?? 0 }}">

        <fieldset>
            <legend class="text-sm font-semibold">Enfoque</legend>
            <div class="mt-2 space-y-2">
                @foreach ($approaches as $approach)
                    @php
                        $unused = [];
                        if ($wbsCount > 0 && ! $approach->allowsKind(\App\Enums\ScopeItemKind::Wbs)) {
                            $unused[] = $wbsCount === 1 ? '1 elemento de la EDT dejará de usarse' : $wbsCount.' elementos de la EDT dejarán de usarse';
                        }
                        if ($backlogCount > 0 && ! $approach->allowsKind(\App\Enums\ScopeItemKind::Backlog)) {
                            $unused[] = $backlogCount === 1 ? '1 elemento del backlog dejará de usarse' : $backlogCount.' elementos del backlog dejarán de usarse';
                        }
                    @endphp
                    <label for="approach_{{ $approach->value }}" class="flex min-h-11 cursor-pointer items-start gap-3 rounded-tarjeta border border-borde p-3 hover:bg-fondo">
                        <input id="approach_{{ $approach->value }}" type="radio" name="approach" value="{{ $approach->value }}" required class="mt-1"
                               @checked($selected === $approach->value)>
                        <span>
                            <span class="block text-sm font-semibold text-texto">{{ $approach->label() }}</span>
                            <span class="block text-xs text-texto-secundario">{{ $approach->description() }}</span>
                            @if($unused !== [])
                                <span class="mt-1 block text-xs font-medium text-salud-ambar">{{ implode(' y ', $unused) }} (se conservan).</span>
                            @endif
                        </span>
                    </label>
                @endforeach
            </div>
            @if($own) @error('approach') <p class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
        </fieldset>

        <div>
            <label for="approach_rationale" class="block text-sm font-semibold">Justificación</label>
            <textarea id="approach_rationale" name="approach_rationale" rows="4" required maxlength="2000" class="{{ $field }}"
                      @if($own && $errors->has('approach_rationale')) aria-invalid="true" aria-describedby="approach_rationale_error" @endif>{{ $own ? old('approach_rationale') : ($plan?->approach_rationale ?? '') }}</textarea>
            @if($own) @error('approach_rationale') <p id="approach_rationale_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
        </div>

        <div class="flex flex-wrap justify-end gap-3 pt-2">
            <button type="button" data-close-dialog="{{ $dialogId }}"
                    class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto hover:bg-fondo">
                Cancelar
            </button>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">
                Guardar enfoque
            </button>
        </div>
    </form>
</x-dialog>
