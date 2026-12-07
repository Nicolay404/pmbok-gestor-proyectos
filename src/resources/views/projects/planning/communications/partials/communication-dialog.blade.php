{{-- Alta o edición de una comunicación del plan (FR-021). Variables: $project, $activeStakeholders, $stakeholderNames, $members, $frequencies, $media, $mode, $communication, $dialogId, $open. --}}
@php
    $own = old('_dialog') === $dialogId;
    $field = 'mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto';
    $selected = $own ? array_map('strval', (array) old('stakeholder_ids', [])) : ($communication?->stakeholder_ids ?? []);
    $currentOwner = $own ? old('owner') : ($communication !== null ? $communication->owner['type'].':'.$communication->owner['id'] : '');
    $action = $mode === 'edit' ? route('communications.update', [$project, $communication]) : route('communications.store', $project);
    $activeIds = $activeStakeholders->map(fn ($stakeholder) => (string) $stakeholder->getKey())->all();
    $kept = collect($communication?->stakeholder_ids ?? [])->reject(fn ($id) => in_array($id, $activeIds, true))->all();
    $ownerListed = $members->contains(fn ($member) => 'team_member:'.$member->getKey() === $currentOwner)
        || $activeStakeholders->contains(fn ($stakeholder) => 'stakeholder:'.$stakeholder->getKey() === $currentOwner);
@endphp

<x-dialog :id="$dialogId" :title="$mode === 'edit' ? 'Editar comunicación' : 'Añadir comunicación'" :open="$open">
    <form method="POST" action="{{ $action }}" class="mt-4 space-y-4">
        @csrf
        @if($mode === 'edit') @method('PUT') @endif
        <input type="hidden" name="_dialog" value="{{ $dialogId }}">

        <div>
            <label for="{{ $dialogId }}_information" class="block text-sm font-semibold">Qué se comunica</label>
            <textarea id="{{ $dialogId }}_information" name="information" rows="3" required maxlength="500" class="{{ $field }}"
                      @if($own && $errors->has('information')) aria-invalid="true" aria-describedby="{{ $dialogId }}_information_error" @endif>{{ $own ? old('information') : ($communication?->information ?? '') }}</textarea>
            @if($own) @error('information') <p id="{{ $dialogId }}_information_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
        </div>

        <fieldset>
            <legend class="text-sm font-semibold">Destinatarios</legend>
            <div class="mt-2 grid max-h-48 gap-1 overflow-y-auto sm:grid-cols-2">
                @foreach ($activeStakeholders as $stakeholder)
                    <label for="{{ $dialogId }}_stakeholder_{{ $stakeholder->getKey() }}" class="inline-flex min-h-11 items-center gap-2 text-sm">
                        <input id="{{ $dialogId }}_stakeholder_{{ $stakeholder->getKey() }}" type="checkbox" name="stakeholder_ids[]" value="{{ $stakeholder->getKey() }}"
                               @checked(in_array((string) $stakeholder->getKey(), $selected, true))>
                        <span>{{ $stakeholder->name }} <span class="text-xs text-texto-secundario">({{ $stakeholder->role }})</span></span>
                    </label>
                @endforeach
                @foreach ($kept as $keptId)
                    @php($former = $stakeholderNames[$keptId] ?? null)
                    <label for="{{ $dialogId }}_stakeholder_{{ $keptId }}" class="inline-flex min-h-11 items-center gap-2 text-sm text-texto-secundario">
                        <input id="{{ $dialogId }}_stakeholder_{{ $keptId }}" type="checkbox" name="stakeholder_ids[]" value="{{ $keptId }}" @checked(in_array($keptId, $selected, true))>
                        <span>{{ $former?->name ?? 'Interesado eliminado' }} (inactivo)</span>
                    </label>
                @endforeach
            </div>
            @if($own) @foreach ($errors->get('stakeholder_ids*') as $messages) @foreach ((array) $messages as $message) <p class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @endforeach @endforeach @endif
        </fieldset>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="{{ $dialogId }}_frequency" class="block text-sm font-semibold">Frecuencia</label>
                <select id="{{ $dialogId }}_frequency" name="frequency" required class="{{ $field }}"
                        @if($own && $errors->has('frequency')) aria-invalid="true" aria-describedby="{{ $dialogId }}_frequency_error" @endif>
                    <option value="">Elige la frecuencia</option>
                    @foreach ($frequencies as $frequency)
                        <option value="{{ $frequency->value }}" @selected((string) ($own ? old('frequency') : ($communication?->frequency?->value ?? '')) === $frequency->value)>{{ $frequency->label() }}</option>
                    @endforeach
                </select>
                @if($own) @error('frequency') <p id="{{ $dialogId }}_frequency_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            </div>
            <div>
                <label for="{{ $dialogId }}_medium" class="block text-sm font-semibold">Medio</label>
                <select id="{{ $dialogId }}_medium" name="medium" required class="{{ $field }}"
                        @if($own && $errors->has('medium')) aria-invalid="true" aria-describedby="{{ $dialogId }}_medium_error" @endif>
                    <option value="">Elige el medio</option>
                    @foreach ($media as $medium)
                        <option value="{{ $medium->value }}" @selected((string) ($own ? old('medium') : ($communication?->medium?->value ?? '')) === $medium->value)>{{ $medium->label() }}</option>
                    @endforeach
                </select>
                @if($own) @error('medium') <p id="{{ $dialogId }}_medium_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            </div>
        </div>

        <div>
            <label for="{{ $dialogId }}_owner" class="block text-sm font-semibold">Responsable</label>
            <select id="{{ $dialogId }}_owner" name="owner" required class="{{ $field }}"
                    @if($own && $errors->has('owner')) aria-invalid="true" aria-describedby="{{ $dialogId }}_owner_error" @endif>
                <option value="">Elige al responsable</option>
                @if($members->isNotEmpty())
                    <optgroup label="Equipo del proyecto">
                        @foreach ($members as $member)
                            <option value="team_member:{{ $member->getKey() }}" @selected($currentOwner === 'team_member:'.$member->getKey())>{{ $member->name }} ({{ $member->role }})</option>
                        @endforeach
                    </optgroup>
                @endif
                @if($activeStakeholders->isNotEmpty())
                    <optgroup label="Interesados">
                        @foreach ($activeStakeholders as $stakeholder)
                            <option value="stakeholder:{{ $stakeholder->getKey() }}" @selected($currentOwner === 'stakeholder:'.$stakeholder->getKey())>{{ $stakeholder->name }} ({{ $stakeholder->role }})</option>
                        @endforeach
                    </optgroup>
                @endif
                @if($communication !== null && ! $ownerListed)
                    <option value="{{ $communication->owner['type'] }}:{{ $communication->owner['id'] }}" @selected($currentOwner === $communication->owner['type'].':'.$communication->owner['id'])>{{ $communication->owner['name'] }} (ya no está activo)</option>
                @endif
            </select>
            @if($own) @error('owner') <p id="{{ $dialogId }}_owner_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
        </div>

        <div class="flex flex-wrap justify-end gap-3 pt-2">
            <button type="button" data-close-dialog="{{ $dialogId }}" class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto hover:bg-fondo">Cancelar</button>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">{{ $mode === 'edit' ? 'Guardar cambios' : 'Añadir' }}</button>
        </div>
    </form>

    @if($mode === 'edit')
        <form method="POST" action="{{ route('communications.destroy', [$project, $communication]) }}" class="mt-6 space-y-3 border-t border-borde pt-4">
            @csrf
            @method('DELETE')
            <p class="text-sm font-semibold text-texto">Eliminar esta comunicación</p>
            <p class="text-sm text-texto-secundario">Se quita del plan. Queda constancia en la auditoría.</p>
            <div class="flex justify-end">
                <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-salud-rojo px-5 text-sm font-semibold text-white hover:opacity-90">Eliminar definitivamente</button>
            </div>
        </form>
    @endif
</x-dialog>
