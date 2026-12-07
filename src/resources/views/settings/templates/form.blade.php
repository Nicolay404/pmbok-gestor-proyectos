{{-- Campos de un entregable tipo. Variables: $domains, $template (opcional). --}}
@php
    $template ??= null;
    $fieldClasses = 'mt-1.5 block min-h-12 w-full rounded-xl border bg-superficie px-3.5 py-2 text-base text-texto';
    $border = fn (string $field): string => $errors->has($field) ? 'border-salud-rojo' : 'border-texto-secundario';
    $selectedDomains = (array) old('domains', $template?->domains ?? []);
    $selectedPhase = old('phase', $template?->phase->value ?? request('fase'));
@endphp

<div class="grid gap-5 md:grid-cols-2">
    <div>
        <label for="phase" class="block text-sm font-semibold text-texto">Fase <span aria-hidden="true">*</span></label>
        <select id="phase" name="phase" required
                @error('phase') aria-invalid="true" aria-describedby="phase-error" @enderror
                class="{{ $fieldClasses }} {{ $border('phase') }}">
            @foreach (\App\Enums\Phase::ordered() as $phase)
                <option value="{{ $phase->value }}" @selected($selectedPhase === $phase->value)>{{ $phase->label() }}</option>
            @endforeach
        </select>
        @error('phase')
            <p id="phase-error" class="mt-1 text-sm font-medium text-salud-rojo">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="key" class="block text-sm font-semibold text-texto">Clave <span aria-hidden="true">*</span></label>
        @if($template)
            <input id="key" type="text" value="{{ $template->key }}" readonly aria-describedby="key-help"
                   class="{{ $fieldClasses }} border-borde bg-fondo font-mono">
            <p id="key-help" class="mt-1 text-xs text-texto-secundario">La clave no se puede cambiar: otras partes del sistema la usan para reconocer el entregable.</p>
        @else
            <input id="key" name="key" type="text" required maxlength="60" pattern="[a-z][a-z0-9_]*" spellcheck="false" autocomplete="off"
                   value="{{ old('key') }}" placeholder="quality_plan"
                   aria-describedby="key-help @error('key') key-error @enderror" @error('key') aria-invalid="true" @enderror
                   class="{{ $fieldClasses }} {{ $border('key') }} font-mono">
            <p id="key-help" class="mt-1 text-xs text-texto-secundario">Minúsculas, números y guiones bajos. No se podrá cambiar después.</p>
            @error('key')
                <p id="key-error" class="mt-1 text-sm font-medium text-salud-rojo">{{ $message }}</p>
            @enderror
        @endif
    </div>

    <div class="md:col-span-2">
        <label for="name" class="block text-sm font-semibold text-texto">Nombre <span aria-hidden="true">*</span></label>
        <input id="name" name="name" type="text" required minlength="3" maxlength="120" autocomplete="off"
               value="{{ old('name', $template?->name) }}"
               @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
               class="{{ $fieldClasses }} {{ $border('name') }}">
        @error('name')
            <p id="name-error" class="mt-1 text-sm font-medium text-salud-rojo">{{ $message }}</p>
        @enderror
    </div>

    <div class="md:col-span-2">
        <label for="description" class="block text-sm font-semibold text-texto">Descripción</label>
        <textarea id="description" name="description" rows="3" maxlength="1000"
                  @error('description') aria-invalid="true" aria-describedby="description-error" @enderror
                  class="{{ $fieldClasses }} {{ $border('description') }}">{{ old('description', $template?->description) }}</textarea>
        @error('description')
            <p id="description-error" class="mt-1 text-sm font-medium text-salud-rojo">{{ $message }}</p>
        @enderror
    </div>

    <fieldset class="md:col-span-2" @error('domains') aria-describedby="domains-error" @enderror>
        <legend class="text-sm font-semibold text-texto">Dominios de desempeño PMBOK 7 <span aria-hidden="true">*</span></legend>
        <div class="mt-2 grid gap-1 sm:grid-cols-2">
            @foreach ($domains as $domain)
                <label class="inline-flex min-h-11 items-center gap-2 text-sm">
                    <input type="checkbox" name="domains[]" value="{{ $domain->value }}" @checked(in_array($domain->value, $selectedDomains, true))>
                    <span>{{ $domain->label() }}</span>
                </label>
            @endforeach
        </div>
        @error('domains')
            <p id="domains-error" class="mt-1 text-sm font-medium text-salud-rojo">{{ $message }}</p>
        @enderror
    </fieldset>

    <div class="md:col-span-2 flex flex-wrap gap-6">
        <label class="inline-flex min-h-11 items-center gap-2 text-sm font-medium">
            <input type="hidden" name="mandatory" value="0">
            <input type="checkbox" name="mandatory" value="1" @checked(old('mandatory', $template?->mandatory ?? true))>
            <span>Obligatorio para avanzar de fase</span>
        </label>
        @if($template)
            <label class="inline-flex min-h-11 items-center gap-2 text-sm font-medium">
                <input type="hidden" name="active" value="0">
                <input type="checkbox" name="active" value="1" @checked(old('active', $template->active))>
                <span>Activo (si lo desactivas, los proyectos nuevos ya no lo reciben)</span>
            </label>
        @endif
    </div>
</div>
