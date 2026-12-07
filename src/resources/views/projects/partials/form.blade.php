{{-- Campos del proyecto (FR-001, FR-002). Variables: $managers, $project (opcional). --}}
@php
    $fieldClasses = 'mt-1.5 block min-h-12 w-full rounded-xl border bg-superficie px-3.5 py-2 text-base text-texto';
    $value = fn (string $field, mixed $default = null) => old($field, $default);
@endphp

<div class="grid gap-5 md:grid-cols-2">
    <div class="md:col-span-2">
        <label for="name" class="block text-sm font-semibold text-texto">Nombre del proyecto <span aria-hidden="true">*</span></label>
        <input id="name" name="name" type="text" required maxlength="120" autocomplete="off"
               value="{{ $value('name', $project?->name) }}"
               @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
               class="{{ $fieldClasses }} {{ $errors->has('name') ? 'border-salud-rojo' : 'border-texto-secundario' }}">
        @error('name')
            <p id="name-error" class="mt-1 text-sm font-medium text-salud-rojo">{{ $message }}</p>
        @enderror
    </div>

    <div class="md:col-span-2">
        <label for="description" class="block text-sm font-semibold text-texto">Descripción</label>
        <textarea id="description" name="description" rows="3" maxlength="2000"
                  @error('description') aria-invalid="true" aria-describedby="description-error" @enderror
                  class="{{ $fieldClasses }} {{ $errors->has('description') ? 'border-salud-rojo' : 'border-texto-secundario' }}">{{ $value('description', $project?->description) }}</textarea>
        @error('description')
            <p id="description-error" class="mt-1 text-sm font-medium text-salud-rojo">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="planned_start" class="block text-sm font-semibold text-texto">Inicio previsto <span aria-hidden="true">*</span></label>
        <input id="planned_start" name="planned_start" type="date" required
               value="{{ $value('planned_start', $project?->planned_start?->toDateString()) }}"
               @error('planned_start') aria-invalid="true" aria-describedby="planned_start-error" @enderror
               class="{{ $fieldClasses }} {{ $errors->has('planned_start') ? 'border-salud-rojo' : 'border-texto-secundario' }}">
        @error('planned_start')
            <p id="planned_start-error" class="mt-1 text-sm font-medium text-salud-rojo">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="planned_end" class="block text-sm font-semibold text-texto">Fin previsto <span aria-hidden="true">*</span></label>
        <input id="planned_end" name="planned_end" type="date" required
               value="{{ $value('planned_end', $project?->planned_end?->toDateString()) }}"
               @error('planned_end') aria-invalid="true" aria-describedby="planned_end-error" @enderror
               class="{{ $fieldClasses }} {{ $errors->has('planned_end') ? 'border-salud-rojo' : 'border-texto-secundario' }}">
        @error('planned_end')
            <p id="planned_end-error" class="mt-1 text-sm font-medium text-salud-rojo">{{ $message }}</p>
        @enderror
    </div>

    <div class="md:col-span-2">
        <label for="manager_id" class="block text-sm font-semibold text-texto">Gerente responsable <span aria-hidden="true">*</span></label>
        <select id="manager_id" name="manager_id" required
                @error('manager_id') aria-invalid="true" aria-describedby="manager_id-error" @enderror
                class="{{ $fieldClasses }} {{ $errors->has('manager_id') ? 'border-salud-rojo' : 'border-texto-secundario' }}">
            <option value="">Selecciona un gerente</option>
            @foreach ($managers as $manager)
                <option value="{{ $manager->getKey() }}" @selected((string) $value('manager_id', $project?->manager_id) === (string) $manager->getKey())>
                    {{ $manager->name }} ({{ $manager->email }})
                </option>
            @endforeach
        </select>
        <p class="mt-1 text-sm text-texto-secundario">Solo aparecen los gerentes activos.</p>
        @error('manager_id')
            <p id="manager_id-error" class="mt-1 text-sm font-medium text-salud-rojo">{{ $message }}</p>
        @enderror
    </div>
</div>

<p class="mt-4 text-sm text-texto-secundario"><span aria-hidden="true">*</span> Campo obligatorio.</p>
