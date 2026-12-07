{{-- Alta o edición de un riesgo (FR-019). Variables: $project, $categories, $strategies, $members, $stakeholders, $mode, $risk, $dialogId, $open. --}}
@php
    $own = old('_dialog') === $dialogId;
    $field = 'mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto';
    $value = fn (string $name, $fallback = '') => $own ? old($name) : ($risk?->{$name} ?? $fallback);
    $currentOwner = $own ? old('owner') : ($risk !== null ? $risk->owner['type'].':'.$risk->owner['id'] : '');
    $action = $mode === 'edit' ? route('risks.update', [$project, $risk]) : route('risks.store', $project);
    $levels = [1 => '1 (muy baja)', 2 => '2 (baja)', 3 => '3 (media)', 4 => '4 (alta)', 5 => '5 (muy alta)'];
    $ownerListed = $members->contains(fn ($member) => 'team_member:'.$member->getKey() === $currentOwner)
        || $stakeholders->contains(fn ($stakeholder) => 'stakeholder:'.$stakeholder->getKey() === $currentOwner);
    $categoryListed = $risk === null || $categories->contains(fn ($category) => (string) $category->getKey() === $risk->category_id);
@endphp

<x-dialog :id="$dialogId" :title="$mode === 'edit' ? 'Editar riesgo' : 'Registrar riesgo'" :open="$open">
    <form method="POST" action="{{ $action }}" class="mt-4 space-y-4">
        @csrf
        @if($mode === 'edit') @method('PUT') @endif
        <input type="hidden" name="_dialog" value="{{ $dialogId }}">

        <div>
            <label for="{{ $dialogId }}_description" class="block text-sm font-semibold">Descripción del riesgo</label>
            <textarea id="{{ $dialogId }}_description" name="description" rows="3" required maxlength="1000" class="{{ $field }}"
                      @if($own && $errors->has('description')) aria-invalid="true" aria-describedby="{{ $dialogId }}_description_error" @endif>{{ $value('description') }}</textarea>
            @if($own) @error('description') <p id="{{ $dialogId }}_description_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
        </div>

        <div>
            <label for="{{ $dialogId }}_category" class="block text-sm font-semibold">Categoría</label>
            <select id="{{ $dialogId }}_category" name="category_id" required class="{{ $field }}"
                    @if($own && $errors->has('category_id')) aria-invalid="true" aria-describedby="{{ $dialogId }}_category_error" @endif>
                <option value="">Elige una categoría</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->getKey() }}" @selected((string) $value('category_id') === (string) $category->getKey())>{{ $category->name }}</option>
                @endforeach
                @unless($categoryListed)
                    <option value="{{ $risk->category_id }}" @selected((string) $value('category_id') === (string) $risk->category_id)>{{ $risk->category_name }} (inactiva)</option>
                @endunless
            </select>
            @if($own) @error('category_id') <p id="{{ $dialogId }}_category_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            @foreach (['probability' => 'Probabilidad', 'impact' => 'Impacto'] as $name => $label)
                <div>
                    <label for="{{ $dialogId }}_{{ $name }}" class="block text-sm font-semibold">{{ $label }}</label>
                    <select id="{{ $dialogId }}_{{ $name }}" name="{{ $name }}" required class="{{ $field }}"
                            @if($own && $errors->has($name)) aria-invalid="true" aria-describedby="{{ $dialogId }}_{{ $name }}_error" @endif>
                        <option value="">Elige un nivel</option>
                        @foreach ($levels as $number => $text)
                            <option value="{{ $number }}" @selected((string) $value($name) === (string) $number)>{{ $text }}</option>
                        @endforeach
                    </select>
                    @if($own) @error($name) <p id="{{ $dialogId }}_{{ $name }}_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
                </div>
            @endforeach
        </div>

        <div>
            <label for="{{ $dialogId }}_strategy" class="block text-sm font-semibold">Estrategia de respuesta</label>
            <select id="{{ $dialogId }}_strategy" name="response_strategy" required class="{{ $field }}"
                    @if($own && $errors->has('response_strategy')) aria-invalid="true" aria-describedby="{{ $dialogId }}_strategy_error" @endif>
                <option value="">Elige una estrategia</option>
                @foreach ($strategies as $strategy)
                    <option value="{{ $strategy->value }}" @selected((string) ($own ? old('response_strategy') : ($risk?->response_strategy?->value ?? '')) === $strategy->value)>{{ $strategy->label() }}</option>
                @endforeach
            </select>
            @if($own) @error('response_strategy') <p id="{{ $dialogId }}_strategy_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
        </div>

        <div>
            <label for="{{ $dialogId }}_plan" class="block text-sm font-semibold">Plan de respuesta</label>
            <textarea id="{{ $dialogId }}_plan" name="response_plan" rows="3" required maxlength="1000" class="{{ $field }}"
                      @if($own && $errors->has('response_plan')) aria-invalid="true" aria-describedby="{{ $dialogId }}_plan_error" @endif>{{ $value('response_plan') }}</textarea>
            @if($own) @error('response_plan') <p id="{{ $dialogId }}_plan_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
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
                @if($stakeholders->isNotEmpty())
                    <optgroup label="Interesados">
                        @foreach ($stakeholders as $stakeholder)
                            <option value="stakeholder:{{ $stakeholder->getKey() }}" @selected($currentOwner === 'stakeholder:'.$stakeholder->getKey())>{{ $stakeholder->name }} ({{ $stakeholder->role }})</option>
                        @endforeach
                    </optgroup>
                @endif
                @if($risk !== null && ! $ownerListed)
                    <option value="{{ $risk->owner['type'] }}:{{ $risk->owner['id'] }}" @selected($currentOwner === $risk->owner['type'].':'.$risk->owner['id'])>{{ $risk->owner['name'] }} (ya no está activo)</option>
                @endif
            </select>
            @if($members->isEmpty() && $stakeholders->isEmpty())
                <p class="mt-1 text-xs text-texto-secundario">Registra primero al <a href="{{ route('team.index', $project) }}" class="font-medium text-primario underline">equipo</a> o a los <a href="{{ route('stakeholders.index', $project) }}" class="font-medium text-primario underline">interesados</a>.</p>
            @endif
            @if($own) @error('owner') <p id="{{ $dialogId }}_owner_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
        </div>

        <div class="flex flex-wrap justify-end gap-3 pt-2">
            <button type="button" data-close-dialog="{{ $dialogId }}" class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto hover:bg-fondo">Cancelar</button>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">{{ $mode === 'edit' ? 'Guardar cambios' : 'Registrar' }}</button>
        </div>
    </form>

    @if($mode === 'edit')
        <form method="POST" action="{{ route('risks.destroy', [$project, $risk]) }}" class="mt-6 space-y-3 border-t border-borde pt-4">
            @csrf
            @method('DELETE')
            <p class="text-sm font-semibold text-texto">Eliminar este riesgo</p>
            <p class="text-sm text-texto-secundario">Se quita del registro. Queda constancia en la auditoría.</p>
            <div class="flex justify-end">
                <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-salud-rojo px-5 text-sm font-semibold text-white hover:opacity-90">Eliminar definitivamente</button>
            </div>
        </form>
    @endif
</x-dialog>
