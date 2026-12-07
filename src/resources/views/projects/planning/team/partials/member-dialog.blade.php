{{-- Alta o edición de un miembro del equipo; la edición incluye la baja y la eliminación (FR-017). Variables: $project, $mode, $member, $dialogId, $open. --}}
@php
    $own = old('_dialog') === $dialogId;
    $field = 'mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto';
    $value = fn (string $name, $fallback = '') => $own ? old($name) : ($member?->{$name} ?? $fallback);
    $joined = $own ? old('joined_on') : ($member?->joined_on?->toDateString() ?? now()->toDateString());
    $action = $mode === 'edit' ? route('team.update', [$project, $member]) : route('team.store', $project);
    $cancel = 'inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto hover:bg-fondo';
@endphp

<x-dialog :id="$dialogId" :title="$mode === 'edit' ? 'Editar a '.$member->name : 'Registrar miembro'" :open="$open">
    <form method="POST" action="{{ $action }}" class="mt-4 space-y-4">
        @csrf
        @if($mode === 'edit') @method('PUT') @endif
        <input type="hidden" name="_dialog" value="{{ $dialogId }}">

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="{{ $dialogId }}_name" class="block text-sm font-semibold">Nombre</label>
                <input id="{{ $dialogId }}_name" name="name" type="text" required maxlength="120" value="{{ $value('name') }}" class="{{ $field }}"
                       @if($own && $errors->has('name')) aria-invalid="true" aria-describedby="{{ $dialogId }}_name_error" @endif>
                @if($own) @error('name') <p id="{{ $dialogId }}_name_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            </div>
            <div>
                <label for="{{ $dialogId }}_role" class="block text-sm font-semibold">Rol en el proyecto</label>
                <input id="{{ $dialogId }}_role" name="role" type="text" required maxlength="120" value="{{ $value('role') }}" class="{{ $field }}"
                       @if($own && $errors->has('role')) aria-invalid="true" aria-describedby="{{ $dialogId }}_role_error" @endif>
                @if($own) @error('role') <p id="{{ $dialogId }}_role_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            </div>
            <div>
                <label for="{{ $dialogId }}_email" class="block text-sm font-semibold">Correo (opcional)</label>
                <input id="{{ $dialogId }}_email" name="email" type="email" maxlength="254" value="{{ $value('email') }}" class="{{ $field }}"
                       @if($own && $errors->has('email')) aria-invalid="true" aria-describedby="{{ $dialogId }}_email_error" @endif>
                @if($own) @error('email') <p id="{{ $dialogId }}_email_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            </div>
            <div>
                <label for="{{ $dialogId }}_allocation" class="block text-sm font-semibold">Dedicación (%)</label>
                <input id="{{ $dialogId }}_allocation" name="allocation" type="number" min="1" max="100" required value="{{ $value('allocation', 100) }}" class="{{ $field }}"
                       @if($own && $errors->has('allocation')) aria-invalid="true" aria-describedby="{{ $dialogId }}_allocation_error" @endif>
                @if($own) @error('allocation') <p id="{{ $dialogId }}_allocation_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            </div>
            <div>
                <label for="{{ $dialogId }}_joined" class="block text-sm font-semibold">Fecha de alta</label>
                <input id="{{ $dialogId }}_joined" name="joined_on" type="date" required value="{{ $joined }}" class="{{ $field }}"
                       @if($own && $errors->has('joined_on')) aria-invalid="true" aria-describedby="{{ $dialogId }}_joined_error" @endif>
                @if($own) @error('joined_on') <p id="{{ $dialogId }}_joined_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            </div>
        </div>

        <div class="flex flex-wrap justify-end gap-3 pt-2">
            <button type="button" data-close-dialog="{{ $dialogId }}" class="{{ $cancel }}">Cancelar</button>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">{{ $mode === 'edit' ? 'Guardar cambios' : 'Registrar' }}</button>
        </div>
    </form>

    @if($mode === 'edit')
        @unless($member->hasLeft())
            @php($ownLeave = old('_dialog') === $dialogId.'-leave')
            <form method="POST" action="{{ route('team.leave', [$project, $member]) }}" class="mt-6 space-y-3 border-t border-borde pt-4"
                @csrf
                @method('PATCH')
                <input type="hidden" name="_dialog" value="{{ $dialogId }}-leave">
                <p class="text-sm font-semibold text-texto">Dar de baja</p>
                <p class="text-sm text-texto-secundario">Deja de recibir asignaciones nuevas y las que tiene se conservan marcadas.</p>
                <div>
                    <label for="{{ $dialogId }}_left" class="block text-sm font-semibold">Fecha de baja</label>
                    <input id="{{ $dialogId }}_left" name="left_on" type="date" required max="{{ now()->toDateString() }}" min="{{ $member->joined_on->toDateString() }}"
                           value="{{ $ownLeave ? old('left_on') : now()->toDateString() }}" class="{{ $field }}"
                           @if($ownLeave && $errors->has('left_on')) aria-invalid="true" aria-describedby="{{ $dialogId }}_left_error" @endif>
                    @if($ownLeave) @error('left_on') <p id="{{ $dialogId }}_left_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="{{ $cancel }}">Dar de baja</button>
                </div>
            </form>
        @endunless

        <form method="POST" action="{{ route('team.destroy', [$project, $member]) }}" class="mt-6 space-y-3 border-t border-borde pt-4">
            @csrf
            @method('DELETE')
            <p class="text-sm font-semibold text-texto">Eliminar del equipo</p>
            <p class="text-sm text-texto-secundario">Solo es posible si no figura en la matriz RACI, en un riesgo ni en una comunicación; si no, dalo de baja.</p>
            <div class="flex justify-end">
                <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-salud-rojo px-5 text-sm font-semibold text-white hover:opacity-90">Eliminar definitivamente</button>
            </div>
        </form>
    @endif
</x-dialog>
