{{-- Campos de un elemento de alcance (FR-003, FR-004). Variables: $prefix, $own, $kind, $item (o null), $parents (opciones de padre o null). --}}
@php
    $field = 'mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto';
    $value = fn (string $name) => $own ? old($name) : ($item[$name] ?? '');
@endphp

<div>
    <label for="{{ $prefix }}_name" class="block text-sm font-semibold">{{ $kind === 'backlog' ? 'Título' : 'Nombre' }}</label>
    <input id="{{ $prefix }}_name" name="name" type="text" required maxlength="160" value="{{ $value('name') }}" class="{{ $field }}"
           @if($own && $errors->has('name')) aria-invalid="true" aria-describedby="{{ $prefix }}_name_error" @endif>
    @if($own) @error('name') <p id="{{ $prefix }}_name_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
</div>

@if($kind === 'wbs' && $parents !== null)
    <div>
        <label for="{{ $prefix }}_parent" class="block text-sm font-semibold">Dentro de</label>
        <select id="{{ $prefix }}_parent" name="parent_id" class="{{ $field }}">
            <option value="">Raíz de la EDT</option>
            @foreach ($parents as $parent)
                <option value="{{ $parent['id'] }}" @selected($own && old('parent_id') === $parent['id'])>{{ $parent['code'] }} {{ $parent['item']['name'] }}</option>
            @endforeach
        </select>
    </div>
@endif

<div>
    <label for="{{ $prefix }}_description" class="block text-sm font-semibold">Descripción (opcional)</label>
    <textarea id="{{ $prefix }}_description" name="description" rows="2" maxlength="1000" class="{{ $field }}"
              @if($own && $errors->has('description')) aria-invalid="true" aria-describedby="{{ $prefix }}_description_error" @endif>{{ $value('description') }}</textarea>
    @if($own) @error('description') <p id="{{ $prefix }}_description_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
</div>

@if($kind === 'backlog')
    <div>
        <label for="{{ $prefix }}_criterion" class="block text-sm font-semibold">Criterio de aceptación (opcional)</label>
        <textarea id="{{ $prefix }}_criterion" name="acceptance_criterion" rows="2" maxlength="500" class="{{ $field }}"
                  @if($own && $errors->has('acceptance_criterion')) aria-invalid="true" aria-describedby="{{ $prefix }}_criterion_error" @endif>{{ $value('acceptance_criterion') }}</textarea>
        @if($own) @error('acceptance_criterion') <p id="{{ $prefix }}_criterion_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
    </div>
    <div>
        <label for="{{ $prefix }}_estimate" class="block text-sm font-semibold">Estimación en puntos (opcional)</label>
        <input id="{{ $prefix }}_estimate" name="estimate" type="number" min="1" max="999" value="{{ $value('estimate') }}" class="{{ $field }}"
               @if($own && $errors->has('estimate')) aria-invalid="true" aria-describedby="{{ $prefix }}_estimate_error" @endif>
        @if($own) @error('estimate') <p id="{{ $prefix }}_estimate_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
    </div>
@endif
