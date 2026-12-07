{{-- Campos del interesado (FR-001, FR-002). Variables: $prefix (ids únicos), $own (el formulario volvió con errores), $stakeholder (o null). --}}
@php
    $field = 'mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto';
    $value = fn (string $name) => $own ? old($name) : ($stakeholder?->{$name} ?? '');
    $levels = [1 => '1 (muy bajo)', 2 => '2 (bajo)', 3 => '3 (medio)', 4 => '4 (alto)', 5 => '5 (muy alto)'];
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="{{ $prefix }}_name" class="block text-sm font-semibold">Nombre</label>
        <input id="{{ $prefix }}_name" name="name" type="text" required maxlength="120" autocomplete="off"
               value="{{ $value('name') }}" class="{{ $field }}"
               @if($own && $errors->has('name')) aria-invalid="true" aria-describedby="{{ $prefix }}_name_error" @endif>
        @if($own) @error('name') <p id="{{ $prefix }}_name_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
    </div>
    <div>
        <label for="{{ $prefix }}_role" class="block text-sm font-semibold">Rol en el proyecto</label>
        <input id="{{ $prefix }}_role" name="role" type="text" required maxlength="120" placeholder="Sponsor, usuario líder…"
               value="{{ $value('role') }}" class="{{ $field }}"
               @if($own && $errors->has('role')) aria-invalid="true" aria-describedby="{{ $prefix }}_role_error" @endif>
        @if($own) @error('role') <p id="{{ $prefix }}_role_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
    </div>
    <div>
        <label for="{{ $prefix }}_organization" class="block text-sm font-semibold">Organización (opcional)</label>
        <input id="{{ $prefix }}_organization" name="organization" type="text" maxlength="120"
               value="{{ $value('organization') }}" class="{{ $field }}">
        @if($own) @error('organization') <p class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
    </div>
    <div>
        <label for="{{ $prefix }}_email" class="block text-sm font-semibold">Correo (opcional)</label>
        <input id="{{ $prefix }}_email" name="email" type="email" maxlength="254" autocomplete="off"
               value="{{ $value('email') }}" class="{{ $field }}"
               @if($own && $errors->has('email')) aria-invalid="true" aria-describedby="{{ $prefix }}_email_error" @endif>
        @if($own) @error('email') <p id="{{ $prefix }}_email_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
    </div>
    @foreach (['power' => 'Poder', 'interest' => 'Interés'] as $level => $label)
        <div>
            <label for="{{ $prefix }}_{{ $level }}" class="block text-sm font-semibold">{{ $label }} (1 a 5; 4 y 5 son alto)</label>
            <select id="{{ $prefix }}_{{ $level }}" name="{{ $level }}" required class="{{ $field }}"
                    @if($own && $errors->has($level)) aria-invalid="true" aria-describedby="{{ $prefix }}_{{ $level }}_error" @endif>
                <option value="">Elige un nivel</option>
                @foreach ($levels as $number => $text)
                    <option value="{{ $number }}" @selected((string) $value($level) === (string) $number)>{{ $text }}</option>
                @endforeach
            </select>
            @if($own) @error($level) <p id="{{ $prefix }}_{{ $level }}_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
        </div>
    @endforeach
</div>

<div>
    <label for="{{ $prefix }}_engagement_strategy" class="block text-sm font-semibold">Estrategia de involucramiento</label>
    <textarea id="{{ $prefix }}_engagement_strategy" name="engagement_strategy" rows="3" required maxlength="1000"
              class="{{ $field }}"
              @if($own && $errors->has('engagement_strategy')) aria-invalid="true" aria-describedby="{{ $prefix }}_strategy_error" @endif>{{ $value('engagement_strategy') }}</textarea>
    @if($own) @error('engagement_strategy') <p id="{{ $prefix }}_strategy_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
</div>
